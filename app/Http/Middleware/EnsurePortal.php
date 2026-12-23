<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Student / parent portal only. Staff are sent to the dashboard. */
class EnsurePortal
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isPortal()) {
            return $next($request);
        }

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            abort(403);
        }

        return redirect()->route('dashboard')->with('error', 'That page is for students and parents.');
    }
}
