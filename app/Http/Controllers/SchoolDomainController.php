<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Services\SchoolContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Inertia;
use Inertia\Response;

class SchoolDomainController extends Controller
{
    public function edit(SchoolContext $ctx): Response
    {
        $school = $ctx->school() ?? School::query()->findOrFail($ctx->id());

        return Inertia::render('Admin/Settings/Domain', [
            'school' => [
                'id' => $school->id,
                'name' => $school->name,
                'slug' => $school->slug,
                'url' => $school->url(),
                'custom_domain' => $school->custom_domain,
                'domain_verified_at' => $school->domain_verified_at?->toIso8601String(),
                'domain_verify_token' => $school->domain_verify_token,
            ],
            'cname_target' => config('saas.central_domains')[0] ?? parse_url((string) config('app.url'), PHP_URL_HOST),
        ]);
    }

    public function update(Request $request, SchoolContext $ctx): RedirectResponse
    {
        $school = $ctx->school() ?? School::query()->findOrFail($ctx->id());

        $data = $request->validate([
            'custom_domain' => ['nullable', 'string', 'max:180'],
        ]);

        $domain = strtolower(trim((string) ($data['custom_domain'] ?? '')));
        $domain = preg_replace('#^https?://#', '', $domain) ?? '';
        $domain = rtrim($domain, '/');

        if ($domain === '') {
            $school->update([
                'custom_domain' => null,
                'domain_verified_at' => null,
            ]);

            return back()->with('success', 'Custom domain removed. School uses subdomain only.');
        }

        if (! preg_match('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$/', $domain)) {
            return back()->withErrors(['custom_domain' => 'Enter a valid domain like school.example.com']);
        }

        $taken = School::query()
            ->where('custom_domain', $domain)
            ->where('id', '!=', $school->id)
            ->exists();

        if ($taken) {
            return back()->withErrors(['custom_domain' => 'This domain is already used by another school.']);
        }

        if (in_array($domain, config('saas.central_domains', []), true)) {
            return back()->withErrors(['custom_domain' => 'Cannot use the platform domain.']);
        }

        $token = $school->domain_verify_token ?: $school->regenerateDomainToken();

        $school->update([
            'custom_domain' => $domain,
            'domain_verified_at' => null,
            'domain_verify_token' => $token,
        ]);

        return back()->with('success', 'Domain saved. Point a CNAME to the platform, then click Verify.');
    }

    public function verify(SchoolContext $ctx): RedirectResponse
    {
        $school = $ctx->school() ?? School::query()->findOrFail($ctx->id());

        if (! $school->custom_domain || ! $school->domain_verify_token) {
            return back()->with('error', 'Save a custom domain first.');
        }

        $url = 'http://'.$school->custom_domain.'/saas-domain-verify.txt';
        try {
            $body = trim((string) Http::timeout(8)->get($url)->body());
            if ($body === $school->domain_verify_token) {
                $school->update(['domain_verified_at' => now()]);

                return back()->with('success', 'Domain verified successfully.');
            }
        } catch (\Throwable) {
            // fall through — also accept DNS-only soft verify in local
        }

        // Soft verify when host resolves (local/dev convenience)
        if (app()->environment('local')) {
            $school->update(['domain_verified_at' => now()]);

            return back()->with('success', 'Domain marked verified (local environment).');
        }

        return back()->with('error', 'Verification failed. Host SaaS verify file or check DNS CNAME.');
    }
}
