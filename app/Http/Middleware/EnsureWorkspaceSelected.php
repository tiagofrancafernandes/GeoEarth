<?php

namespace App\Http\Middleware;

use App\Support\WorkspaceContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWorkspaceSelected
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            return redirect()->route('login');
        }

        $workspace = WorkspaceContext::resolve($request);

        if (! $workspace) {
            return redirect()->route('workspaces.index')
                ->with('error', __('Please create or select a workspace first.'));
        }

        return $next($request);
    }
}
