<?php

namespace App\Http\Middleware;

use App\Services\BranchContext;
use App\Services\SaasContent;
use App\Services\SchoolContext;
use App\Services\SiteSettings;
use App\Support\Seo;
use App\Support\SiteData;
use App\Support\StorageCleanup;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Middleware;
use Throwable;

class HandleInertiaRequests extends Middleware
{
    /** @var string */
    protected $rootView = 'app';

    /** The public website is a separate Vue app with its own root template. */
    public function rootView(Request $request): string
    {
        return $this->isWebsite($request) ? 'site.app' : $this->rootView;
    }

    /**
     * Website pages get their own asset version, so an Inertia visit from the admin app to the website
     * (or back) turns into a full page load instead of rendering a page the other app doesn't have.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request).($this->isWebsite($request) ? '-site' : '');
    }

    private function isWebsite(Request $request): bool
    {
        // Auth pages under /s/{slug}/admin must stay on the admin Vue app.
        if ($request->routeIs(
            'tenant.login',
            'tenant.login.store',
            'tenant.portal.login',
            'tenant.portal.login.store',
        )) {
            return false;
        }

        // Public school website shell (site.js + SiteLayout) — not the admin/SaaS app.
        if ($request->routeIs(
            'site.*',
            'tenant.*',
            'apply',
            'apply.*',
            'results.public',
            'admit.scan',
            'id.scan',
            'visit',
            'visit.store',
        )) {
            return true;
        }

        // Apex "/" is SaaS on the platform host, but the school site on subdomain/custom domain.
        if ($request->routeIs('saas.home') && ! app(SchoolContext::class)->isPlatform()) {
            return true;
        }

        return false;
    }

    /**
     * Props shared with every page.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        if ($this->isWebsite($request)) {
            return [
                ...parent::share($request),
                'web' => fn () => app(SiteData::class)->payload(),
                'seo' => fn () => app(Seo::class)->forPath($request->getPathInfo()),
                'demo' => [
                'is_demo_session' => (bool) $request->session()->get('is_demo_session', false),
                'mode' => $request->session()->get('demo_mode'),
                'school_id' => $request->session()->get('demo_school_id'),
            ],
            'flash' => [
                    'success' => fn () => $request->session()->get('success'),
                    'error' => fn () => $request->session()->get('error'),
                ],
            ];
        }

        $user = $request->user();
        $site = app(SiteSettings::class)->payload();
        $branch = app(BranchContext::class)->payload();
        $school = app(SchoolContext::class)->payload();
        if ($school['is_platform'] ?? false) {
            $brand = trim((string) (SaasContent::all()['brand_name'] ?? '')) ?: 'স্কুল সফটওয়্যার';
            $site['site_name'] = $brand;
            $site['school_name_bn'] = $brand;
            $site['pwa_name'] = $brand;
        }
        if ($user && $user->isStaff()) {
            $user->loadMissing('customRole');
        }

        // Once per 24h: clear safe junk while an admin/staff session is active (XAMPP-friendly).
        if ($user && ($user->isAdmin() || $user->isStaff())) {
            try {
                app(StorageCleanup::class)->autoCleanIfDue();
            } catch (Throwable) {
                /* never block the UI for cleanup */
            }
        }

        return [
            ...parent::share($request),
            'appName' => $site['school_name_bn'],
            'saasContent' => fn () => ($school['is_platform'] ?? false) ? SaasContent::all() : null,
            'site' => $site,
            'branch' => $branch,
            'school' => $school,
            'academic_session' => fn () => \App\Models\AcademicSession::query()->where('is_current', true)->value('name'),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'avatar_url' => $user->avatarUrl(),
                    'role' => $user->role,
                    'custom_role_id' => $user->custom_role_id,
                    'school_id' => $user->school_id,
                    'branch_id' => $user->branch_id,
                    'is_admin' => $user->isAdmin(),
                    'is_super_admin' => $user->isSuperAdmin(),
                    'is_portal' => $user->isPortal(),
                    'permissions' => $user->isStaff() || $user->isAdmin() ? $user->permissionKeys() : [],
                    'initials' => collect(explode(' ', trim($user->name)))
                        ->filter()
                        ->take(2)
                        ->map(fn ($part) => Str::upper(Str::substr($part, 0, 1)))
                        ->implode(''),
                ] : null,
            ],
            'notifications' => fn () => $user ? [
                'unread' => $user->unreadNotifications()->count(),
                'recent' => $user->notifications()->latest()->limit(5)->get()->map(fn ($n) => [
                    'id' => $n->id,
                    'title' => $n->data['title'] ?? 'Notification',
                    'body' => $n->data['body'] ?? '',
                    'level' => $n->data['level'] ?? 'info',
                    'read' => $n->read_at !== null,
                    'created_at' => $n->created_at->toIso8601String(),
                ])->all(),
            ] : ['unread' => 0, 'recent' => []],
            'demo' => [
                'is_demo_session' => (bool) $request->session()->get('is_demo_session', false),
                'mode' => $request->session()->get('demo_mode'),
                'school_id' => $request->session()->get('demo_school_id'),
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'status' => fn () => $request->session()->get('status'),
                'print_url' => fn () => $request->session()->get('print_url'),
            ],
        ];
    }
}
