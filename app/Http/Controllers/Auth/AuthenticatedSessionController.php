<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'remember' => ['boolean'],
            'selected_user_id' => ['nullable', 'integer'],
        ]);

        $login = trim((string) $request->input('email'));
        $throttleKey = Str::transliterate(Str::lower($login).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            event(new Lockout($request));
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => trans('auth.throttle', [
                    'seconds' => $seconds,
                    'minutes' => ceil($seconds / 60),
                ]),
            ]);
        }

        $query = User::query()->with('school:id,name');
        if (str_contains($login, '@')) {
            $query->whereRaw('LOWER(email) = ?', [Str::lower($login)]);
        } else {
            $query->where(function ($q) use ($login) {
                $q->where('username', $login)
                    ->orWhere('phone', $login)
                    ->orWhereRaw('LOWER(email) = ?', [Str::lower($login)]);
            });
        }

        $password = (string) $request->input('password');
        $matches = $query->get()->filter(
            fn (User $candidate) => Hash::check($password, $candidate->password)
        )->values();

        if ($matches->isEmpty()) {
            RateLimiter::hit($throttleKey);

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        $selectedId = $request->integer('selected_user_id');
        if ($selectedId > 0) {
            $user = $matches->firstWhere('id', $selectedId);
            if (! $user) {
                throw ValidationException::withMessages([
                    'email' => trans('auth.failed'),
                ]);
            }
        } elseif ($matches->count() > 1) {
            return back()
                ->withErrors(['account_selection' => 'Multiple accounts matched. Please select the account you want to sign in to.'])
                ->with('login_accounts', $matches->map(fn (User $u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'role' => $u->role,
                    'school_name' => $u->school?->name ?? 'Platform',
                ])->all())
                ->onlyInput('email', 'remember');
        } else {
            $user = $matches->first();
        }

        RateLimiter::clear($throttleKey);

        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        // Deterministic role & portal resolution:
        // 1) Super Admin -> Super Admin Dashboard
        if ($user->isSuperAdmin()) {
            return redirect()->intended(route('platform.dashboard'));
        }

        // Tenant context for school users
        if ($user->school_id) {
            $request->session()->put('current_school_id', $user->school_id);
        }

        // 2) School Admin / Accountant / Staff -> Admin/Staff Portal
        if ($user->hasRole(User::ROLE_ADMIN, User::ROLE_ACCOUNTANT, User::ROLE_STAFF)) {
            $this->ensureBranchSession($request, $user);

            return redirect()->intended(url('/dashboard'));
        }

        // 3) Teacher -> Teacher Portal
        if ($user->hasRole(User::ROLE_TEACHER)) {
            $this->ensureBranchSession($request, $user);

            return redirect()->intended(url('/dashboard'));
        }

        // 4) Student / Guardian -> Student Portal
        if ($user->isPortal()) {
            return redirect()->intended(route('portal'));
        }

        return redirect()->intended(url('/dashboard'));
    }

    private function ensureBranchSession(Request $request, User $user): void
    {
        if ($user->branch_id) {
            $request->session()->put('current_branch_id', $user->branch_id);
        } elseif (! $request->session()->has('current_branch_id')) {
            $request->session()->put('current_branch_id', Branch::defaultId());
        }
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $logoutUrl = trim((string) (\App\Services\SaasContent::all()['logout_redirect_url'] ?? ''));

        return $logoutUrl !== '' ? redirect()->to($logoutUrl) : redirect()->route('login');
    }
}
