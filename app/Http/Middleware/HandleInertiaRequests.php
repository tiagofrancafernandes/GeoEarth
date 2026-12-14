<?php

namespace App\Http\Middleware;

use App\Support\WorkspaceContext;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $currentWorkspace = $user ? WorkspaceContext::resolve($request) : null;

        return [
            ...parent::share($request),
            'locale' => fn () => app()->getLocale(),
            'mapbox' => [
                'token' => config('services.mapbox.token'),
            ],
            'auth' => fn () => $user ? [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'roles' => $user->getRoleNames()->values(),
                    'permissions' => $user->getAllPermissions()->pluck('name')->values(),
                ],
                'workspaces' => $user->workspaces()->get(['workspaces.id', 'workspaces.name', 'workspaces.slug', 'workspaces.is_personal', 'workspaces.owner_id']),
                'currentWorkspace' => $currentWorkspace ? [
                    'id' => $currentWorkspace->id,
                    'name' => $currentWorkspace->name,
                    'slug' => $currentWorkspace->slug,
                    'is_personal' => $currentWorkspace->is_personal,
                    'owner_id' => $currentWorkspace->owner_id,
                ] : null,
                'currentWorkspaceRole' => $currentWorkspace ? $user->workspaceRole($currentWorkspace) : null,
            ] : null,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
