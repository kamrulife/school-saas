<?php

use App\Http\Middleware\BlockDemoDeletes;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\IdentifySchool;
use App\Http\Middleware\RedirectLegacyDomain;
use App\Http\Middleware\RememberThemePreview;
use App\Http\Middleware\SetCurrentBranch;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([
        __DIR__.'/../app/Console/Commands',
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(prepend: [
            RedirectLegacyDomain::class,
        ]);

        $middleware->web(append: [
            IdentifySchool::class,
            SetCurrentBranch::class,
            RememberThemePreview::class,
            BlockDemoDeletes::class,
            HandleInertiaRequests::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'iclock/*',
            'zkteco/*',
            'saas/sslcommerz/*',
            'saas/pay/*',
            'demo/cleanup',
        ]);

        $middleware->alias([
            'admin' => EnsureAdmin::class,
            'super_admin' => EnsureSuperAdmin::class,
            'role' => EnsureRole::class,
            'permission' => EnsurePermission::class,
            'staff' => \App\Http\Middleware\EnsureStaff::class,
            'portal' => \App\Http\Middleware\EnsurePortal::class,
            'school.tenant' => \App\Http\Middleware\EnsureSchoolTenant::class,
            'school.path' => \App\Http\Middleware\BindSchoolFromPath::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('portal', 'portal/*')) {
                return route('portal.login');
            }
            if ($request->is('platform', 'platform/*')) {
                return route('platform.login');
            }

            return route('login');
        });
        $middleware->redirectUsersTo(function () {
            $user = auth()->user();
            if ($user?->isSuperAdmin()) {
                return route('platform.dashboard');
            }

            return $user?->isPortal() ? route('portal') : route('dashboard');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Expired CSRF/session token (419) or rate limit (429): bounce back with a friendly
        // message instead of showing a raw error page inside an Inertia modal.
        // JSON callers (the offline-sync endpoint) keep the real status code.
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            if ($request->expectsJson() && ! $request->header('X-Inertia')) {
                return $response;
            }

            return match ($response->getStatusCode()) {
                419 => back()->with('error', 'Your session expired. Please try again.'),
                429 => back()->with('error', 'Too many attempts. Please wait a moment and try again.'),
                default => $response,
            };
        });
    })->create();
