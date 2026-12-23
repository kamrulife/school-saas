<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\SeoPage;
use App\Support\Seo;
use App\Support\WebUploads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class SeoController extends Controller
{
    public function __construct(private readonly Seo $seo) {}

    public function index(): InertiaResponse
    {
        $urls = $this->seo->urls();

        return Inertia::render('Admin/Seo/Index', [
            'pages' => $this->seo->adminRows(),
            'sitemap_url' => url('/sitemap.xml'),
            'sitemap_count' => count($urls),
            'google_verification' => $this->seo->googleVerification(),
        ]);
    }

    public function verification(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'google_verification' => ['nullable', 'string', 'max:500'],
        ]);

        $this->seo->saveGoogleVerification((string) ($data['google_verification'] ?? ''));
        Activity::record($request->user()->id, 'seo.verification', 'Saved Google Search Console verification');

        return back()->with('success', 'সার্চ কনসোল ভেরিফিকেশন সেভ হয়েছে।');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'path' => ['required', 'string', 'max:190'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'meta_keywords' => ['nullable', 'string', 'max:500'],
            'og_title' => ['nullable', 'string', 'max:180'],
            'og_description' => ['nullable', 'string', 'max:500'],
            'og_image' => ['nullable', 'image', 'max:5120'],
            'remove_image' => ['nullable', 'boolean'],
        ]);

        abort_unless($this->seo->allowedPath($data['path']), 422);

        $row = SeoPage::query()->firstOrNew(['theme' => $this->seo->theme(), 'path' => $data['path']]);
        $row->fill([
            'meta_title' => trim((string) ($data['meta_title'] ?? '')) ?: null,
            'meta_description' => trim((string) ($data['meta_description'] ?? '')) ?: null,
            'meta_keywords' => trim((string) ($data['meta_keywords'] ?? '')) ?: null,
            'og_title' => trim((string) ($data['og_title'] ?? '')) ?: null,
            'og_description' => trim((string) ($data['og_description'] ?? '')) ?: null,
        ]);

        if ($request->boolean('remove_image') && $row->og_image) {
            WebUploads::delete($row->og_image);
            $row->og_image = null;
        }

        if ($request->hasFile('og_image')) {
            WebUploads::delete($row->og_image);
            $row->og_image = WebUploads::store($request->file('og_image'), 'seo', true);
        }

        $row->save();

        Activity::record($request->user()->id, 'seo.updated', 'Updated SEO for '.$row->path);

        return back()->with('success', 'এসইও সেভ হয়েছে।');
    }

    public function sitemap(Request $request): RedirectResponse
    {
        $this->seo->forgetSitemap();
        $count = count($this->seo->urls());

        Activity::record($request->user()->id, 'seo.sitemap', 'Created sitemap with '.$count.' links');

        return back()->with('success', 'সাইটম্যাপ তৈরি হয়েছে। '.$count.' টি লিঙ্ক আছে।');
    }
}
