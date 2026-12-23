<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Staff panel only. Students and parents are sent to their portal. */
class EnsureStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isPortal()) {
            return redirect()->route('portal');
        }

        return $next($request);
    }
}
