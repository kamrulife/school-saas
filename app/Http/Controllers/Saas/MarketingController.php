<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Services\SaasContent;
use App\Services\SchoolContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MarketingController extends Controller
{
    public function home(SchoolContext $schools): Response|RedirectResponse
    {
        // Always allow /saas; on school hosts "/" stays the school site via route closure.
        return Inertia::render('Saas/Home', [
            'packages' => Package::query()->where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function pricing(SchoolContext $schools): Response|RedirectResponse
    {
        return Inertia::render('Saas/Pricing', [
            'packages' => Package::query()->where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function features(SchoolContext $schools): Response|RedirectResponse
    {
        return Inertia::render('Saas/Features');
    }

    public function contact(SchoolContext $schools): Response|RedirectResponse
    {
        return Inertia::render('Saas/Contact');
    }

    public function downloadApk(): StreamedResponse
    {
        $content = SaasContent::all();
        $path = (string) ($content['apk_path'] ?? '');
        $name = (string) ($content['apk_name'] ?? 'xeneex-school.apk');

        if ($path === '' || ! Storage::disk('public')->exists($path)) {
            abort(404, 'APK not available yet.');
        }

        return Storage::disk('public')->download($path, $name, [
            'Content-Type' => 'application/vnd.android.package-archive',
        ]);
    }
}
