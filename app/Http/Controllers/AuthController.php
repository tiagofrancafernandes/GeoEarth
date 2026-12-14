<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Workspace;
use App\Support\WorkspaceContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    public function showLogin(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        $request->session()->regenerate();
        WorkspaceContext::resolve($request);

        return redirect()->intended(route('layers.index'));
    }

    public function showRegister(): Response
    {
        return Inertia::render('Auth/Register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'extra_workspace_name' => ['nullable', 'string', 'max:120'],
        ]);

        $activeWorkspace = DB::transaction(function () use ($validated): Workspace {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);

            if (method_exists($user, 'assignRole')) {
                $user->assignRole('member');
            }

            $personalWorkspace = Workspace::create([
                'name' => $user->name,
                'slug' => Workspace::generateUniqueSlug($user->name),
                'owner_id' => $user->id,
                'is_personal' => true,
            ]);

            $personalWorkspace->members()->attach($user->id, [
                'role' => Workspace::ROLE_OWNER,
            ]);

            $active = $personalWorkspace;

            if (! empty($validated['extra_workspace_name'])) {
                $extraWorkspace = Workspace::create([
                    'name' => $validated['extra_workspace_name'],
                    'slug' => Workspace::generateUniqueSlug($validated['extra_workspace_name']),
                    'owner_id' => $user->id,
                    'is_personal' => false,
                ]);

                $extraWorkspace->members()->attach($user->id, [
                    'role' => Workspace::ROLE_OWNER,
                ]);

                $active = $extraWorkspace;
            }

            Auth::login($user);

            return $active;
        });

        $request->session()->regenerate();
        $request->session()->put(WorkspaceContext::SESSION_KEY, $activeWorkspace->id);

        return redirect()->route('layers.index')
            ->with('success', __('Account and workspace created successfully.'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('map.index');
    }
}
