<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectLegacyDomain
{
    /**
     * Redirect GET/HEAD requests from legacy domains (e.g. school.xeneex.com)
     * to the configured primary domain without breaking POST/CSRF or causing loops.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('app.legacy_redirect_enabled', false)) {
            return $next($request);
        }

        if (! $request->isMethodSafe()) {
            return $next($request);
        }

        $primaryDomain = strtolower((string) config('app.primary_domain', 'beddaloy.com'));
        $currentHost = strtolower($request->getHost());

        if ($primaryDomain === '' || $currentHost === $primaryDomain || $currentHost === 'www.'.$primaryDomain) {
            return $next($request);
        }

        $legacyHosts = ['school.xeneex.com', 'www.school.xeneex.com'];

        if (in_array($currentHost, $legacyHosts, true)) {
            return redirect()->away('https://'.$primaryDomain.$request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
