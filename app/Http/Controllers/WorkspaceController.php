<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Workspace;
use App\Support\WorkspaceContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $currentWorkspace = WorkspaceContext::resolve($request);

        $workspaces = $user->workspaces()->with('owner:id,name,email')->get();
        $members = $currentWorkspace
            ? $currentWorkspace->members()->get(['users.id', 'users.name', 'users.email'])
            : collect();

        return Inertia::render('Workspaces/Index', [
            'workspaces' => $workspaces,
            'currentWorkspace' => $currentWorkspace,
            'members' => $members,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $user = $request->user();

        $workspace = DB::transaction(function () use ($validated, $user): Workspace {
            $workspace = Workspace::create([
                'name' => $validated['name'],
                'slug' => Workspace::generateUniqueSlug($validated['name']),
                'owner_id' => $user->id,
                'is_personal' => false,
            ]);

            $workspace->members()->attach($user->id, [
                'role' => Workspace::ROLE_OWNER,
            ]);

            return $workspace;
        });

        $request->session()->put(WorkspaceContext::SESSION_KEY, $workspace->id);

        return back()->with('success', __('Workspace created successfully.'));
    }

    public function switch(Request $request, Workspace $workspace): RedirectResponse
    {
        $user = $request->user();
        $isMember = $user->workspaces()->where('workspaces.id', $workspace->id)->exists();

        if (! $isMember && ! $user->hasRole('super-admin')) {
            abort(403);
        }

        $request->session()->put(WorkspaceContext::SESSION_KEY, $workspace->id);

        $previous = url()->previous();
        $parsed = parse_url($previous);
        if (! empty($parsed['query'])) {
            parse_str($parsed['query'], $query);
            if (array_key_exists('workspace', $query)) {
                $query['workspace'] = $workspace->slug;
                $targetUrl = ($parsed['path'] ?? '/') . '?' . http_build_query($query);

                return redirect($targetUrl)
                    ->with('success', __('Switched workspace to :name.', ['name' => $workspace->name]));
            }
        }

        return back()->with('success', __('Switched workspace to :name.', ['name' => $workspace->name]));
    }

    public function inviteMember(Request $request, Workspace $workspace): RedirectResponse
    {
        if (! $request->user()->isWorkspaceOwner($workspace)) {
            abort(403);
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'role' => ['required', 'string', Rule::in([Workspace::ROLE_OWNER, Workspace::ROLE_EDITOR, Workspace::ROLE_VIEWER])],
        ]);

        $targetUser = User::where('email', $validated['email'])->firstOrFail();

        $workspace->members()->syncWithoutDetaching([
            $targetUser->id => ['role' => $validated['role']],
        ]);

        $workspace->members()->updateExistingPivot($targetUser->id, [
            'role' => $validated['role'],
        ]);

        return back()->with('success', __('Member invited / updated successfully.'));
    }

    public function updateMemberRole(Request $request, Workspace $workspace, User $user): RedirectResponse
    {
        if (! $request->user()->isWorkspaceOwner($workspace)) {
            abort(403);
        }

        if ((int) $workspace->owner_id === (int) $user->id) {
            return back()->with('error', __('Cannot change the role of the workspace owner. Transfer ownership instead.'));
        }

        $validated = $request->validate([
            'role' => ['required', 'string', Rule::in([Workspace::ROLE_OWNER, Workspace::ROLE_EDITOR, Workspace::ROLE_VIEWER])],
        ]);

        $workspace->members()->updateExistingPivot($user->id, [
            'role' => $validated['role'],
        ]);

        return back()->with('success', __('Member role updated successfully.'));
    }

    public function removeMember(Request $request, Workspace $workspace, User $user): RedirectResponse
    {
        if (! $request->user()->isWorkspaceOwner($workspace)) {
            abort(403);
        }

        if ((int) $workspace->owner_id === (int) $user->id) {
            return back()->with('error', __('Cannot remove the workspace owner.'));
        }

        $workspace->members()->detach($user->id);

        return back()->with('success', __('Member removed from workspace.'));
    }

    public function transferOwnership(Request $request, Workspace $workspace): RedirectResponse
    {
        $currentUser = $request->user();

        if ((int) $workspace->owner_id !== (int) $currentUser->id && ! $currentUser->hasRole('super-admin')) {
            abort(403);
        }

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $newOwner = User::findOrFail($validated['user_id']);
        $previousOwnerId = $workspace->owner_id;

        DB::transaction(function () use ($workspace, $newOwner, $previousOwnerId): void {
            $workspace->update(['owner_id' => $newOwner->id]);

            $workspace->members()->syncWithoutDetaching([
                $newOwner->id => ['role' => Workspace::ROLE_OWNER],
            ]);
            $workspace->members()->updateExistingPivot($newOwner->id, [
                'role' => Workspace::ROLE_OWNER,
            ]);

            if ((int) $previousOwnerId !== (int) $newOwner->id) {
                $workspace->members()->updateExistingPivot($previousOwnerId, [
                    'role' => Workspace::ROLE_EDITOR,
                ]);
            }
        });

        return back()->with('success', __('Workspace ownership transferred to :name.', ['name' => $newOwner->name]));
    }
}
