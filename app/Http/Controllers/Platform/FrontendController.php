<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\SaasContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FrontendController extends Controller
{
    public function edit(): Response
    {
        $user = Auth::user();

        return Inertia::render('Platform/Frontend', [
            'content' => SaasContent::all(),
            'superAdmin' => [
                'email' => $user?->email ?? '',
                'username' => $user?->username ?? '',
            ],
        ]);
    }

    public function updateCredentials(Request $request): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user && $user->isSuperAdmin(), 403);

        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'username' => ['nullable', 'string', 'max:100', Rule::unique('users', 'username')->ignore($user->id)],
            'current_password' => ['nullable', 'string', 'required_with:new_password'],
            'new_password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);

        if (! empty($data['new_password'])) {
            if (! Hash::check((string) ($data['current_password'] ?? ''), $user->password)) {
                return back()->withErrors([
                    'current_password' => 'বর্তমান পাসওয়ার্ড সঠিক নয়।',
                ]);
            }
            $user->password = Hash::make($data['new_password']);
        }

        $user->email = $data['email'];
        $user->username = $data['username'] ?: null;
        $user->save();

        return back()->with('success', 'Super Admin credentials updated.');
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
            'landing_video' => ['nullable', 'file', 'mimes:mp4,webm,ogg,mov', 'max:102400'],
            'remove_landing_video' => ['nullable', 'boolean'],
            'apk' => [
                'nullable',
                'file',
                'max:204800', // 200 MB
                function (string $attribute, mixed $value, \Closure $fail) {
                    if ($value instanceof \Illuminate\Http\UploadedFile) {
                        $ext = strtolower($value->getClientOriginalExtension());
                        if ($ext !== 'apk') {
                            $fail('The Android App must be a valid .apk file.');
                        }
                    }
                },
            ],
            'remove_apk' => ['nullable', 'boolean'],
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
        $content['landing_video_file_url'] = $this->storeBrandFile(
            $request,
            'landing_video',
            'remove_landing_video',
            (string) ($content['landing_video_file_url'] ?? ''),
            'landing-video'
        );
        if ($request->hasFile('landing_video')) {
            $content['landing_video_enabled'] = true;
        }

        if ($request->boolean('remove_apk')) {
            $this->deleteApk((string) ($content['apk_path'] ?? ''));
            $content['apk_path'] = '';
            $content['apk_name'] = '';
            $content['apk_size'] = 0;
            $content['apk_updated_at'] = '';
        }

        if ($request->hasFile('apk')) {
            $this->deleteApk((string) ($content['apk_path'] ?? ''));
            $apkFile = $request->file('apk');
            $originalName = $apkFile->getClientOriginalName() ?: 'xeneex-school.apk';
            $storedName = 'app-'.time().'.apk';
            Storage::disk('public')->makeDirectory('apps');
            $path = $apkFile->storeAs('apps', $storedName, 'public');

            $content['apk_path'] = $path;
            $content['apk_name'] = $originalName;
            $content['apk_size'] = $apkFile->getSize() ?: 0;
            $content['apk_updated_at'] = now()->toDateTimeString();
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

        return '/uploads/saas/'.$name.'?v='.time();
    }

    private function deleteUpload(string $url): void
    {
        $cleanUrl = (string) (parse_url($url, PHP_URL_PATH) ?: $url);
        if (! str_starts_with($cleanUrl, '/uploads/saas/')) {
            return;
        }
        $path = public_path(ltrim($cleanUrl, '/'));
        if (is_file($path)) {
            @unlink($path);
        }
    }

    private function deleteApk(string $path): void
    {
        if ($path !== '' && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
