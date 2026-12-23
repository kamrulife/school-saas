<?php

namespace App\Http\Middleware;

use App\Services\SchoolContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Block school public pages on the SaaS apex host (no school selected). */
class EnsureSchoolTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $ctx = app(SchoolContext::class);
        if ($ctx->isPlatform() || ! $ctx->id()) {
            return redirect('/');
        }

        return $next($request);
    }
}
