<?php

namespace App\Http\Middleware;

use App\Models\School;
use App\Services\SchoolContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolve current tenant:
 * 1) Path /s/{slug}/... (set later by BindSchoolFromPath — skip if already set)
 * 2) Verified custom domain
 * 3) Subdomain {slug}.central.com
 * 4) Central/local host → SaaS platform (or logged-in school user's school for admin)
 */
class IdentifySchool
{
    public function __construct(private SchoolContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        // Path tenancy middleware already bound the school
        if ($this->context->school() && ! $this->context->isPlatform()) {
            return $next($request);
        }

        $host = strtolower(trim($request->getHost(), '[]'));
        $central = array_map('strtolower', config('saas.central_domains', []));
        $localHosts = ['localhost', '127.0.0.1', '::1', '0.0.0.0'];
        $isCentral = in_array($host, $central, true) || in_array($host, $localHosts, true);

        // Path hint before routing finishes (e.g. from earlier rewrite) — usually unused
        if ($slug = $request->attributes->get('school_path_slug')) {
            $school = School::query()->where('slug', $slug)->whereIn('status', ['active', 'trial'])->first();
            if ($school) {
                $this->context->set($school, false);

                return $next($request);
            }
        }

        // Verified custom domain
        $byDomain = School::query()
            ->where('custom_domain', $host)
            ->whereNotNull('domain_verified_at')
            ->whereIn('status', ['active', 'trial'])
            ->first();

        if ($byDomain) {
            $this->context->set($byDomain, false);

            return $next($request);
        }

        // Subdomain of a central domain
        $slug = $this->subdomainSlug($host, $central);
        if ($slug) {
            $school = School::query()
                ->where('slug', $slug)
                ->whereIn('status', ['active', 'trial'])
                ->first();

            if ($school) {
                $this->context->set($school, false);

                return $next($request);
            }

            abort(404, 'School not found.');
        }

        // Main SaaS domain / localhost
        if ($isCentral) {
            $user = $request->user();
            // School staff browsing admin on the apex host → scope to their school
            if ($user && ! $user->isSuperAdmin() && $user->school_id && ! $user->isPortal()) {
                $school = School::query()->find($user->school_id);
                if ($school && $school->isActive()) {
                    $this->context->set($school, false);

                    return $next($request);
                }
            }

            // Guests + super admin → SaaS / platform mode
            $this->context->set(null, true);

            return $next($request);
        }

        // Unknown host → platform (do not silently open school #1)
        $this->context->set(null, true);

        return $next($request);
    }

    /** @param list<string> $central */
    private function subdomainSlug(string $host, array $central): ?string
    {
        foreach ($central as $domain) {
            if ($domain === '' || $host === $domain || in_array($domain, ['localhost', '127.0.0.1', '::1'], true)) {
                continue;
            }
            $suffix = '.'.$domain;
            if (str_ends_with($host, $suffix)) {
                $sub = substr($host, 0, -strlen($suffix));
                if ($sub !== '' && ! str_contains($sub, '.')) {
                    return $sub;
                }
            }
        }

        return null;
    }
}
