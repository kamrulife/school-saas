<?php

namespace App\Services;

use App\Models\Setting;
use App\Services\SchoolContext;
use App\Support\ThemePreview;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Key/value site settings (name, logos, favicon, currency) with a cache layer.
 * Uploaded files live on the "branding" disk (public/uploads/branding).
 */
class SiteSettings
{
    public const CACHE_KEY = 'site.settings';

    private function cacheKey(): string
    {
        $schoolId = app(SchoolContext::class)->id();

        return self::CACHE_KEY.'.'.($schoolId ?? 'platform');
    }

    private function schoolId(): ?int
    {
        return app(SchoolContext::class)->id();
    }

    /** Settings that hold an uploaded file path. */
    public const FILE_KEYS = [
        'header_logo',
        'dark_logo',
        'light_logo',
        'logo_bn',
        'logo_en',
        'favicon',
        'admission_form_logo',
        'admission_watermark',
        'marksheet_signature',
        'marksheet_watermark',
        'certificate_logo',
        'certificate_signature',
        'certificate_verifier_signature',
        'certificate_background',
        'admit_card_logo',
        'admit_card_signature',
        'id_card_logo',
        'id_card_signature',
    ];

    /** @return array<string, string|null> */
    public function all(): array
    {
        $schoolId = $this->schoolId();

        return Cache::rememberForever($this->cacheKey(), function () use ($schoolId) {
            $q = Setting::query();
            if ($schoolId === null) {
                $q->whereNull('school_id');
            } else {
                $q->where('school_id', $schoolId);
            }

            return $q->pluck('value', 'key')->all();
        });
    }

    public function get(string $key, mixed $default = null): mixed
    {
        if ($key === 'frontend_theme' && ($preview = $this->previewTheme()) !== null) {
            return $preview;
        }

        return $this->all()[$key] ?? $default;
    }

    /** Design 1–4 preview (super admin or public /demo/{n}). Never written to settings. */
    private function previewTheme(): ?string
    {
        $theme = ThemePreview::active();
        if ($theme === null) {
            return null;
        }

        $request = request();
        $onWebsite = $request->routeIs(
            'site.*',
            'tenant.*',
            'apply',
            'apply.*',
            'results.public',
            'admit.scan',
            'id.scan',
            'visit',
            'visit.store',
        ) || ($request->routeIs('saas.home') && ! app(SchoolContext::class)->isPlatform());

        return $onWebsite ? $theme : null;
    }

    /** @param array<string, string|null> $values */
    public function set(array $values): void
    {
        $schoolId = $this->schoolId();

        foreach ($values as $key => $value) {
            Setting::updateOrCreate(
                ['school_id' => $schoolId, 'key' => $key],
                ['value' => $value]
            );
        }

        Cache::forget($this->cacheKey());
    }

    public function disk(): Filesystem
    {
        return Storage::disk('branding');
    }

    /** Longest side (px) kept per setting; favicons never need to be large. */
    private const MAX_SIDE = [
        'favicon' => 256,
        'marksheet_signature' => 1200,
        'marksheet_watermark' => 1600,
        'certificate_logo' => 800,
        'certificate_signature' => 1200,
        'certificate_verifier_signature' => 1200,
        'certificate_background' => 2400,
        'admit_card_logo' => 800,
        'admit_card_signature' => 1200,
        'id_card_logo' => 800,
        'id_card_signature' => 1200,
    ];

    /**
     * Convert an uploaded image to WebP (max ~200 KB, best quality that fits), store it for `$key`
     * and delete the previous file. Returns the new file name.
     */
    public function storeFile(string $key, UploadedFile $file): string
    {
        $contents = app(ImageOptimizer::class)->toWebp($file, 200 * 1024, self::MAX_SIDE[$key] ?? 1600);
        $name = Str::slug(str_replace('_', '-', $key)).'-'.Str::lower(Str::random(12)).'.webp';

        $this->deleteFile($key);
        $this->disk()->put($name, $contents);

        return $name;
    }

    public function deleteFile(string $key): void
    {
        $current = $this->get($key);

        if ($current && $this->disk()->exists($current)) {
            $this->disk()->delete($current);
        }
    }

    public function url(?string $file): ?string
    {
        return $file ? $this->disk()->url($file) : null;
    }

    /** @return array{code: string, name: string, symbol: string, decimals: int} */
    public function currency(): array
    {
        $list = config('currencies.list');
        $code = $this->get('currency');
        $code = isset($list[$code]) ? $code : config('currencies.default');

        return ['code' => $code, ...$list[$code]];
    }

    /** Developer credit on the right of the footer (not editable in settings). */
    public function footerCredit(): string
    {
        return $this->defaultFooterCredit();
    }

    /** Text on the left of the footer; defaults to a copyright line. */
    public function footerCreditLeft(): string
    {
        return str_replace('{year}', date('Y'), trim((string) $this->get('footer_credit_left')) ?: $this->defaultFooterCreditLeft());
    }

    public function defaultFooterCredit(): string
    {
        return 'Software Development by {icon} Surokkha IT';
    }

    /** Hummingbird mark used by `{icon}` in the footer (not the school favicon). */
    public function footerIconUrl(): string
    {
        return '/images/surokkha.png';
    }

    public function defaultFooterCreditLeft(): string
    {
        return '© {year} '.($this->get('site_name') ?: config('app.name')).'. All rights reserved.';
    }

    public const THEMES = ['light', 'dark', 'system'];

    public const LANGUAGES = ['bn', 'en'];

    /** Saved admin language. A browser that already picked one keeps that choice. */
    public function language(): string
    {
        $language = $this->get('language');

        return in_array($language, self::LANGUAGES, true) ? $language : 'bn';
    }

    /** Name shown on the installed app (home screen and install dialog). */
    public function pwaName(): string
    {
        $name = trim((string) $this->get('site_name'));

        if ($name !== '') {
            return $name;
        }

        return app(WebsiteSettings::class)->schoolName() ?: (string) config('app.name');
    }

    /** Uploaded image used as the PWA icon. Favicon first, then the sidebar logos. */
    public function pwaLogoFile(): ?string
    {
        foreach (['favicon', 'dark_logo', 'header_logo', 'light_logo'] as $key) {
            $file = $this->get($key);

            if (is_string($file) && $file !== '' && $this->disk()->exists($file)) {
                return $file;
            }
        }

        return null;
    }

    public function pwaIconUrl(int $size = 180): string
    {
        $size = in_array($size, [180, 192, 512], true) ? $size : 180;

        return '/pwa-icon/'.$size.'.png?v='.rawurlencode($this->pwaLogoFile() ?: 'default');
    }

    /** Default colour theme (browsers can still override it with the top-bar toggle). */
    public function theme(): string
    {
        $theme = $this->get('theme');

        return in_array($theme, self::THEMES, true) ? $theme : 'system';
    }

    /** Everything the front-end needs (shared with every Inertia page and the Blade root view). */
    public function payload(): array
    {
        $web = app(WebsiteSettings::class);
        $eiin = trim((string) $web->get('web_eiin'));
        $college = trim((string) $web->get('web_college_code'));
        $meta = collect([$eiin, $college])->filter()->implode(', ');

        return [
            'site_name' => $this->get('site_name') ?: config('app.name'),
            'school_name_bn' => $web->schoolName() ?: ($this->get('site_name') ?: config('app.name')),
            'school_meta' => $meta,
            'school_address' => $this->get('school_address') ?: '',
            'header_logo_url' => $this->url($this->get('header_logo')),
            'dark_logo_url' => $this->url($this->get('dark_logo')),
            'light_logo_url' => $this->url($this->get('light_logo')),
            'logo_bn_url' => $this->url($this->get('logo_bn')),
            'logo_en_url' => $this->url($this->get('logo_en')),
            'language' => $this->language(),
            'footer_credit' => $this->footerCredit(),
            'footer_credit_left' => $this->footerCreditLeft(),
            'footer_icon_url' => $this->footerIconUrl(),
            'favicon_url' => $this->url($this->get('favicon')),
            'pwa_name' => $this->pwaName(),
            'pwa_icon_url' => $this->pwaIconUrl(180),
            'currency' => $this->currency(),
            'theme' => $this->theme(),
            'frontend_theme' => in_array($this->get('frontend_theme'), ['1', '2', '3', '4'], true) ? $this->get('frontend_theme') : '1',
        ];
    }
}
