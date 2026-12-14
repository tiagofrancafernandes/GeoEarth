<?php

namespace App\Support;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\Request;

class WorkspaceContext
{
    public const SESSION_KEY = 'current_workspace_id';
    private const REQUEST_ATTR = '_resolved_workspace';

    public static function resolve(Request $request): ?Workspace
    {
        if ($request->attributes->has(self::REQUEST_ATTR)) {
            return $request->attributes->get(self::REQUEST_ATTR);
        }

        $user = $request->user();
        $requestedParam = $request->query('workspace');

        if (! $user instanceof User) {
            if (is_string($requestedParam) && trim($requestedParam) !== '') {
                $request->session()->flash('error', __('Sign in to access workspace ":workspace".', [
                    'workspace' => trim($requestedParam),
                ]));
            }
            $request->attributes->set(self::REQUEST_ATTR, null);

            return null;
        }

        if (is_string($requestedParam) && trim($requestedParam) !== '') {
            $param = trim($requestedParam);
            $target = Workspace::query()
                ->where('slug', $param)
                ->when(ctype_digit($param), fn ($q) => $q->orWhere('id', (int) $param))
                ->first();

            if (! $target) {
                $request->session()->flash('error', __('Workspace ":workspace" was not found.', [
                    'workspace' => $param,
                ]));
            } else {
                $isMember = $user->workspaces()->where('workspaces.id', $target->id)->exists();

                if ($isMember || $user->hasRole('super-admin')) {
                    $request->session()->put(self::SESSION_KEY, $target->id);
                    $request->attributes->set(self::REQUEST_ATTR, $target);

                    return $target;
                }

                $request->session()->flash('error', __('You do not have permission to access workspace ":name".', [
                    'name' => $target->name,
                ]));
            }
        }

        $workspaceId = $request->session()->get(self::SESSION_KEY);

        if ($workspaceId) {
            $workspace = $user->workspaces()->where('workspaces.id', $workspaceId)->first();

            if ($workspace) {
                $request->attributes->set(self::REQUEST_ATTR, $workspace);

                return $workspace;
            }
        }

        $fallback = $user->workspaces()->first() ?? $user->ownedWorkspaces()->first();

        if ($fallback) {
            $request->session()->put(self::SESSION_KEY, $fallback->id);
        }

        $request->attributes->set(self::REQUEST_ATTR, $fallback);

        return $fallback;
    }
}
