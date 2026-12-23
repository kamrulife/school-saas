<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function createPortal(): Response
    {
        return Inertia::render('Auth/PortalLogin');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        if ($request->user()->isPortal()) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'Students and parents sign in from the student login page.',
            ]);
        }

        $request->session()->regenerate();

        $user = $request->user();

        if ($user->isSuperAdmin()) {
            return redirect()->intended(route('platform.dashboard'));
        }

        if ($user->branch_id) {
            $request->session()->put('current_branch_id', $user->branch_id);
        } elseif (! $request->session()->has('current_branch_id')) {
            $request->session()->put('current_branch_id', \App\Models\Branch::defaultId());
        }

        // After path-tenant login (/s/{slug}/admin), land on school dashboard
        return redirect()->intended(url('/dashboard'));
    }

    public function storePortal(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        if (! $request->user()->isPortal()) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'Staff sign in from the admin login page.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('portal'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $home = $request->user()?->isPortal() ? 'portal.login' : 'login';

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($home);
    }
}
