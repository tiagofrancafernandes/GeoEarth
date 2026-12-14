<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class UserManagementController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('users.manage') || $request->user()->hasRole('super-admin'), 403);

        $users = User::query()
            ->with(['roles:id,name', 'permissions:id,name'])
            ->orderBy('name')
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'roles' => $u->roles->pluck('name'),
                'permissions' => $u->permissions->pluck('name'),
            ]);

        return Inertia::render('Admin/Users', [
            'users' => $users,
            'roles' => Role::query()->orderBy('name')->pluck('name'),
            'permissions' => Permission::query()->orderBy('name')->pluck('name'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('users.manage') || $request->user()->hasRole('super-admin'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'roles' => ['sometimes', 'array'],
            'roles.*' => ['string', 'exists:roles,name'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        DB::transaction(function () use ($validated): void {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);

            $user->syncRoles($validated['roles'] ?? ['member']);
            $user->syncPermissions($validated['permissions'] ?? []);

            $personalWorkspace = Workspace::create([
                'name' => $user->name,
                'slug' => Workspace::generateUniqueSlug($user->name),
                'owner_id' => $user->id,
                'is_personal' => true,
            ]);

            $personalWorkspace->members()->attach($user->id, [
                'role' => Workspace::ROLE_OWNER,
            ]);
        });

        return back()->with('success', __('User created successfully.'));
    }

    public function updatePermissions(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->can('permissions.manage') || $request->user()->hasRole('super-admin'), 403);

        $validated = $request->validate([
            'roles' => ['sometimes', 'array'],
            'roles.*' => ['string', 'exists:roles,name'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $user->syncRoles($validated['roles'] ?? []);
        $user->syncPermissions($validated['permissions'] ?? []);

        return back()->with('success', __('User permissions updated successfully.'));
    }
}
