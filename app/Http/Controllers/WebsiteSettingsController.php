<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Services\SiteSettings;
use App\Services\WebsiteSettings;
use App\Support\WebUploads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WebsiteSettingsController extends Controller
{
    public function __construct(private readonly WebsiteSettings $web, private readonly SiteSettings $site) {}

    public function edit(): Response
    {
        $sections = collect(WebsiteSettings::schema())->map(fn ($section, $id) => [
            'id' => $id,
            'title' => $section['title'],
            'fields' => collect($section['fields'])->map(fn ($f, $key) => [
                'key' => $key,
                'label' => $f[0],
                'type' => $f[1],
                'default' => $f[2],
                'hint' => $f[3] ?? null,
            ])->values(),
        ])->values();

        return Inertia::render('Admin/Website/Settings', [
            'sections' => $sections,
            'values' => $this->web->values(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $fields = WebsiteSettings::fields();
        $rules = [];

        foreach ($fields as $key => [, $type]) {
            $rules[$key] = match ($type) {
                'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{3,8}$/'],
                'number' => ['nullable', 'integer', 'min:0', 'max:1000'],
                'toggle' => ['nullable', 'boolean'],
                'image' => ['nullable', 'image', 'max:8192'],
                'file' => ['nullable', 'file', 'mimes:mp3,mpga,ogg,wav,m4a,pdf', 'max:20480'],
                'textarea' => ['nullable', 'string', 'max:5000'],
                default => ['nullable', 'string', 'max:2000'],
            };
        }

        foreach ($fields as $key => [, $type]) {
            if (in_array($type, ['image', 'file'], true) && ! $request->hasFile($key)) {
                $request->merge([$key => null]);
            }
        }

        $data = $request->validate($rules);
        $values = [];

        foreach ($fields as $key => [, $type]) {
            if (in_array($type, ['image', 'file'], true)) {
                if ($request->hasFile($key)) {
                    WebUploads::delete($this->site->get($key));
                    $values[$key] = WebUploads::store($request->file($key), 'settings', $type === 'image');
                } elseif ($request->boolean("remove_{$key}")) {
                    WebUploads::delete($this->site->get($key));
                    // Empty string (not null) so the built-in default picture is not brought back.
                    $values[$key] = '';
                } elseif ($request->boolean("reset_{$key}")) {
                    WebUploads::delete($this->site->get($key));
                    $values[$key] = null;
                }

                continue;
            }

            if (! $request->exists($key)) {
                continue;
            }

            $values[$key] = $type === 'toggle' ? ($request->boolean($key) ? '1' : '0') : trim((string) ($data[$key] ?? ''));
        }

        $this->site->set($values);

        Activity::record($request->user()->id, 'website.settings', 'Updated website settings');

        return back()->with('success', 'Website settings saved.');
    }
}
