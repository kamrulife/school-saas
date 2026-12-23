<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\SaasContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FrontendController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('Platform/Frontend', [
            'content' => SaasContent::all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'content' => ['required', 'array'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
            'favicon' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,ico', 'max:512'],
            'remove_favicon' => ['nullable', 'boolean'],
            'hero' => ['nullable', 'image', 'max:4096'],
            'remove_hero' => ['nullable', 'boolean'],
        ]);

        $content = $data['content'];
        $content['logo_url'] = $this->storeBrandFile(
            $request,
            'logo',
            'remove_logo',
            (string) ($content['logo_url'] ?? ''),
            'logo'
        );
        $content['favicon_url'] = $this->storeBrandFile(
            $request,
            'favicon',
            'remove_favicon',
            (string) ($content['favicon_url'] ?? ''),
            'favicon'
        );
        $content['hero_image_url'] = $this->storeBrandFile(
            $request,
            'hero',
            'remove_hero',
            (string) ($content['hero_image_url'] ?? ''),
            'hero'
        );
        if ($content['hero_image_url'] === '') {
            $content['hero_image_url'] = '/site/images/saas-hero-school.png';
        }

        SaasContent::save($content);

        return back()->with('success', 'SaaS frontend saved.');
    }

    private function storeBrandFile(Request $request, string $fileKey, string $removeKey, string $current, string $prefix): string
    {
        if ($request->boolean($removeKey)) {
            $this->deleteUpload($current);
            $current = '';
        }

        if (! $request->hasFile($fileKey)) {
            return $current;
        }

        $this->deleteUpload($current);
        $file = $request->file($fileKey);
        $dir = public_path('uploads/saas');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $name = $prefix.'-'.time().'.'.strtolower($file->getClientOriginalExtension() ?: 'png');
        $file->move($dir, $name);

        return '/uploads/saas/'.$name;
    }

    private function deleteUpload(string $url): void
    {
        if (! str_starts_with($url, '/uploads/saas/')) {
            return;
        }
        $path = public_path(ltrim($url, '/'));
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
