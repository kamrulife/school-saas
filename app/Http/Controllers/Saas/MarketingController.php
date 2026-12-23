<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Services\SchoolContext;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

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
}
