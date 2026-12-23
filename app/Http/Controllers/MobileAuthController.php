<?php

namespace App\Http\Controllers;

use App\Models\MobileLoginToken;
use App\Models\User;
use App\Services\QrSvg;
use App\Services\SiteSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Staff + student Android / PWA login via one-time QR codes.
 */
class MobileAuthController extends Controller
{
    public function showLogin(SiteSettings $site): Response
    {
        return Inertia::render('Auth/AppLogin', [
            'school' => $this->schoolPayload($site),
        ]);
    }

    public function showStudentLogin(SiteSettings $site): Response
    {
        return Inertia::render('Auth/StudentAppLogin', [
            'school' => $this->schoolPayload($site),
        ]);
    }

    public function page(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user && $user->isStaff(), 403);

        return Inertia::render('Admin/AppQr', [
            'user_name' => $user->name,
            'role' => $user->role,
            'app_login_url' => url('/app'),
        ]);
    }

    public function studentPage(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user && $user->isPortal(), 403);

        $roleLabel = match ($user->role) {
            User::ROLE_PARENT => 'অভিভাবক',
            User::ROLE_TEMP => 'ভর্তি আবেদনকারী',
            default => 'স্টুডেন্ট',
        };

        return Inertia::render('Portal/AppQr', [
            'user_name' => $user->name,
            'role' => $roleLabel,
            'app_login_url' => url('/student-app'),
        ]);
    }

    public function issue(Request $request, QrSvg $qr): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isStaff(), 403);

        return $this->issueFor($user, $qr, 'nexus-staff', 'Staff app QR');
    }

    public function issueStudent(Request $request, QrSvg $qr): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isPortal(), 403);

        return $this->issueFor($user, $qr, 'nexus-student', 'Student app QR');
    }

    public function consume(Request $request): RedirectResponse|JsonResponse
    {
        return $this->consumeFor($request, staff: true);
    }

    public function consumeStudent(Request $request): RedirectResponse|JsonResponse
    {
        return $this->consumeFor($request, staff: false);
    }

    private function issueFor(User $user, QrSvg $qr, string $app, string $label): JsonResponse
    {
        $issued = MobileLoginToken::issue($user, 15, $label);
        $payload = $this->qrPayload($issued['plain'], $user, $app);

        return response()->json([
            'payload' => $payload,
            'qr_svg' => $qr->render(json_encode($payload, JSON_UNESCAPED_SLASHES), 220),
            'expires_at' => $issued['model']->expires_at?->toIso8601String(),
            'ttl_seconds' => max(0, (int) now()->diffInSeconds($issued['model']->expires_at, false)),
        ]);
    }

    private function consumeFor(Request $request, bool $staff): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'min:20', 'max:80'],
        ]);

        $token = MobileLoginToken::findValid($data['token']);

        if (! $token) {
            throw ValidationException::withMessages([
                'token' => $staff
                    ? 'This QR code is invalid or has expired. Generate a new one from the web panel.'
                    : 'এই QR কোড অবৈধ বা মেয়াদ শেষ। পোর্টাল থেকে নতুন QR নিন।',
            ]);
        }

        $user = $token->user;

        if ($staff) {
            if (! $user || ! $user->isStaff()) {
                throw ValidationException::withMessages([
                    'token' => 'This QR code is not linked to a staff account.',
                ]);
            }
        } elseif (! $user || ! $user->isPortal()) {
            throw ValidationException::withMessages([
                'token' => 'এই QR কোড স্টুডেন্ট/অভিভাবক অ্যাকাউন্টের নয়।',
            ]);
        }

        $token->forceFill([
            'used_at' => now(),
            'used_ip' => $request->ip(),
            'used_ua' => substr((string) $request->userAgent(), 0, 255),
        ])->save();

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        if ($user->branch_id) {
            $request->session()->put('current_branch_id', $user->branch_id);
        }

        $redirect = $staff ? route('dashboard') : route('portal');

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json([
                'ok' => true,
                'redirect' => $redirect,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'role' => $user->role,
                ],
            ]);
        }

        return redirect()->intended($redirect);
    }

    /** @return array<string, mixed> */
    private function schoolPayload(SiteSettings $site): array
    {
        return [
            'name' => $site->get('site_name') ?: config('app.name'),
            'url' => rtrim(config('app.url'), '/'),
        ];
    }

    /** @return array<string, mixed> */
    private function qrPayload(string $plain, User $user, string $app): array
    {
        return [
            'v' => 1,
            'app' => $app,
            'url' => rtrim(config('app.url'), '/'),
            'token' => $plain,
            'user' => $user->name,
            'role' => $user->role,
            'issued_at' => now()->toIso8601String(),
        ];
    }
}
