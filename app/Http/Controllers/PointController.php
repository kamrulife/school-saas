<?php

namespace App\Http\Controllers;

use App\Models\Grade;
use App\Services\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PointController extends Controller
{
    public function index(SiteSettings $settings): Response
    {
        return Inertia::render('Admin/Points/Index', [
            'grades' => Grade::query()->orderByDesc('min_percent')->get(),
            'settings' => [
                'pass_gpa' => (string) $settings->get('pass_gpa', '1'),
                'show_failed_as_zero' => (bool) $settings->get('show_failed_as_zero', true),
            ],
        ]);
    }

    public function update(Request $request, SiteSettings $settings): RedirectResponse
    {
        $data = $request->validate([
            'pass_gpa' => ['required', 'numeric', 'min:0', 'max:5'],
            'show_failed_as_zero' => ['boolean'],
        ]);

        $settings->set([
            'pass_gpa' => (string) $data['pass_gpa'],
            'show_failed_as_zero' => $request->boolean('show_failed_as_zero') ? '1' : '0',
        ]);

        return back()->with('success', 'Point settings saved.');
    }
}
