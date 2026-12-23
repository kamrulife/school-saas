<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Support\ThemePreview;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class DemoController extends Controller
{
    public function index(): Response
    {
        $school = ThemePreview::school();

        $demos = [
            ['theme' => '1', 'name' => 'ডিজাইন ১', 'text' => 'বর্তমান ক্যাম্পাস ফ্রন্টএন্ড।'],
            ['theme' => '2', 'name' => 'ডিজাইন ২', 'text' => 'আলাদা হেডার, হিরো ও কার্ড লেআউট।'],
            ['theme' => '3', 'name' => 'ডিজাইন ৩', 'text' => 'শিক্ষালয় ডিজাইন।'],
            ['theme' => '4', 'name' => 'ডিজাইন ৪', 'text' => 'Elite Design। আলাদা মেনু, স্লাইডার ও ফুটার।'],
        ];

        return Inertia::render('Platform/Demos', [
            'school' => $school ? ['name' => $school->name, 'slug' => $school->slug] : null,
            'demos' => array_map(fn (array $demo) => $demo + [
                'href' => '/demo/'.$demo['theme'],
                'image' => '/site/images/theme-previews/design-'.$demo['theme'].'.png',
            ], $demos),
        ]);
    }

    /** Permanent public entry: /demo/1 … /demo/4 — anyone can open; theme is session-only. */
    public function launch(string $theme): RedirectResponse
    {
        $school = ThemePreview::school();
        abort_unless($school, 404, 'Demo school not found.');

        ThemePreview::enable($theme, public: true);

        return redirect('/s/'.$school->slug.'?preview='.$theme);
    }
}
