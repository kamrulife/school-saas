<?php

namespace App\Http\Middleware;

use App\Support\Permissions;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Blocks staff users from modules their role permissions do not include. */
class EnsurePermission
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || $user->isPortal() || $user->isAdmin()) {
            return $next($request);
        }

        $permission = Permissions::forPath($request->path());
        if ($permission === null || $user->canAccess($permission)) {
            return $next($request);
        }

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            abort(403, 'Missing permission: '.$permission);
        }

        return redirect()->route('dashboard')->with('error', 'You do not have permission to access that module.');
    }
}
