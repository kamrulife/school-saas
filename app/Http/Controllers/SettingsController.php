<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Services\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function __construct(private readonly SiteSettings $settings) {}

    public function edit(): Response
    {
        $site = $this->settings->payload();

        return Inertia::render('Admin/Settings/General', [
            'settings' => [
                'site_name' => $site['site_name'],
                'currency' => $site['currency']['code'],
                'theme' => $site['theme'],
                'language' => $site['language'],
                'header_logo_url' => $site['header_logo_url'],
                'dark_logo_url' => $site['dark_logo_url'],
                'light_logo_url' => $site['light_logo_url'],
                'logo_bn_url' => $site['logo_bn_url'],
                'logo_en_url' => $site['logo_en_url'],
                // Raw text as saved (empty = default), so the form shows exactly what was typed.
                'footer_credit_left' => (string) $this->settings->get('footer_credit_left', ''),
                'default_footer_credit_left' => $this->settings->defaultFooterCreditLeft(),
                'favicon_url' => $site['favicon_url'],
                'admission_fee_required' => (string) $this->settings->get('admission_fee_required', '0'),
                'admission_fee' => (string) $this->settings->get('admission_fee', '0'),
                'admission_min_birth_year' => (string) $this->settings->get('admission_min_birth_year', '2005'),
                'admission_max_birth_year' => (string) $this->settings->get('admission_max_birth_year', (string) (date('Y') - 3)),
                'admission_form_logo_url' => $this->settings->url($this->settings->get('admission_form_logo')),
                'admission_watermark_url' => $this->settings->url($this->settings->get('admission_watermark')),
            ],
            'currencies' => collect(config('currencies.list'))
                ->map(fn ($c, $code) => ['code' => $code, ...$c])
                ->values(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:60'],
            'currency' => ['required', Rule::in(array_keys(config('currencies.list')))],
            'theme' => ['required', Rule::in(SiteSettings::THEMES)],
            'language' => ['required', Rule::in(SiteSettings::LANGUAGES)],
            // Any upload is converted to WebP (<= ~200 KB), so the input limit can be generous.
            'header_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'dark_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'light_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'logo_bn' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'logo_en' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'footer_credit_left' => ['nullable', 'string', 'max:160'],
            'favicon' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'admission_fee_required' => ['nullable', 'boolean'],
            'admission_fee' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'admission_min_birth_year' => ['nullable', 'integer', 'min:1950', 'max:2100'],
            'admission_max_birth_year' => ['nullable', 'integer', 'min:1950', 'max:2100'],
            'admission_form_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'admission_watermark' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
        ], [
            'header_logo.max' => 'The header logo may not be larger than 5 MB.',
            'dark_logo.max' => 'The dark logo may not be larger than 5 MB.',
            'light_logo.max' => 'The light logo may not be larger than 5 MB.',
            'logo_bn.max' => 'The Bengali logo may not be larger than 5 MB.',
            'logo_en.max' => 'The English logo may not be larger than 5 MB.',
            'favicon.max' => 'The favicon may not be larger than 5 MB.',
        ]);

        $values = [
            'site_name' => trim($data['site_name']),
            'currency' => $data['currency'],
            'theme' => $data['theme'],
            'language' => $data['language'],
            'footer_credit_left' => trim((string) ($data['footer_credit_left'] ?? '')) ?: null,
            'admission_fee_required' => $request->boolean('admission_fee_required') ? '1' : '0',
            'admission_fee' => (string) ($data['admission_fee'] ?? 0),
            'admission_min_birth_year' => (string) ($data['admission_min_birth_year'] ?? 2005),
            'admission_max_birth_year' => (string) ($data['admission_max_birth_year'] ?? (date('Y') - 3)),
        ];

        // The footer no longer shows a logo: clean up one uploaded earlier.
        if ($this->settings->get('footer_logo')) {
            $this->settings->deleteFile('footer_logo');
            $values['footer_logo'] = null;
        }

        foreach (SiteSettings::FILE_KEYS as $key) {
            if ($request->hasFile($key)) {
                try {
                    $values[$key] = $this->settings->storeFile($key, $request->file($key));
                } catch (RuntimeException) {
                    throw ValidationException::withMessages([$key => 'This image could not be processed. Try a different file.']);
                }
            } elseif ($request->boolean("remove_{$key}")) {
                $this->settings->deleteFile($key);
                $values[$key] = null;
            }
        }

        $this->settings->set($values);

        Activity::record($request->user()->id, 'settings.updated', 'Updated general settings');

        return back()->with('success', 'Settings saved.');
    }

    public function marksheet(): Response
    {
        return Inertia::render('Admin/Settings/Marksheet', [
            'settings' => [
                'signature_url' => $this->settings->url($this->settings->get('marksheet_signature')),
                'watermark_url' => $this->settings->url($this->settings->get('marksheet_watermark')),
            ],
        ]);
    }

    public function updateMarksheet(Request $request): RedirectResponse
    {
        $request->validate([
            'marksheet_signature' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'marksheet_watermark' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
        ], [
            'marksheet_signature.max' => 'The signature may not be larger than 5 MB.',
            'marksheet_watermark.max' => 'The watermark may not be larger than 5 MB.',
        ]);

        $values = $this->storeOrRemoveFiles($request, ['marksheet_signature', 'marksheet_watermark']);

        if ($values !== []) {
            $this->settings->set($values);
        }

        Activity::record($request->user()->id, 'settings.updated', 'Updated marksheet settings');

        return back()->with('success', 'Marksheet settings saved.');
    }

    public function testimonial(): Response
    {
        return $this->certificatePage('testimonial');
    }

    public function certificate(): Response
    {
        return $this->certificatePage('certificate');
    }

    private function certificatePage(string $variant): Response
    {
        return Inertia::render('Admin/Settings/Certificate', [
            'variant' => $variant,
            'settings' => [
                'logo_url' => $this->settings->url($this->settings->get('certificate_logo')),
                'signature_url' => $this->settings->url($this->settings->get('certificate_signature'))
                    ?: $this->settings->url($this->settings->get('marksheet_signature')),
                'verifier_signature_url' => $this->settings->url($this->settings->get('certificate_verifier_signature')),
                'background_url' => $this->settings->url($this->settings->get('certificate_background'))
                    ?: '/images/certificates/proshongsa-bg-landscape.png',
                'has_custom_background' => (bool) $this->settings->get('certificate_background'),
                'principal_name' => (string) $this->settings->get('certificate_principal_name', ''),
                'principal_title' => (string) $this->settings->get('certificate_principal_title', 'Principal'),
                'verifier_label' => (string) $this->settings->get('certificate_verifier_label', "Verifier's Signature"),
                'title_bn' => (string) $this->settings->get('certificate_title_bn', 'প্রশংসা পত্র'),
                'email' => (string) $this->settings->get('certificate_email', ''),
                'website' => (string) $this->settings->get('certificate_website', ''),
            ],
        ]);
    }

    public function updateCertificate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'certificate_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'certificate_signature' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'certificate_verifier_signature' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'certificate_background' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:10240'],
            'principal_name' => ['nullable', 'string', 'max:120'],
            'principal_title' => ['nullable', 'string', 'max:80'],
            'verifier_label' => ['nullable', 'string', 'max:80'],
            'title_bn' => ['nullable', 'string', 'max:80'],
            'email' => ['nullable', 'string', 'max:120'],
            'website' => ['nullable', 'string', 'max:160'],
        ], [
            'certificate_logo.max' => 'The logo may not be larger than 5 MB.',
            'certificate_signature.max' => 'The signature may not be larger than 5 MB.',
            'certificate_verifier_signature.max' => 'The verifier signature may not be larger than 5 MB.',
            'certificate_background.max' => 'The background may not be larger than 10 MB.',
        ]);

        $values = [];

        // Full settings form sends text fields; background-only uploads skip them.
        if ($request->exists('principal_name') || $request->exists('title_bn')) {
            $values = [
                'certificate_principal_name' => trim((string) ($data['principal_name'] ?? '')) ?: null,
                'certificate_principal_title' => trim((string) ($data['principal_title'] ?? '')) ?: 'Principal',
                'certificate_verifier_label' => trim((string) ($data['verifier_label'] ?? '')) ?: "Verifier's Signature",
                'certificate_title_bn' => trim((string) ($data['title_bn'] ?? '')) ?: 'প্রশংসা পত্র',
                'certificate_email' => trim((string) ($data['email'] ?? '')) ?: null,
                'certificate_website' => trim((string) ($data['website'] ?? '')) ?: null,
            ];
        }

        foreach (['certificate_logo', 'certificate_signature', 'certificate_verifier_signature', 'certificate_background'] as $key) {
            if ($request->hasFile($key)) {
                try {
                    $values[$key] = $this->settings->storeFile($key, $request->file($key));
                } catch (RuntimeException) {
                    throw ValidationException::withMessages([$key => 'This image could not be processed. Try a different file.']);
                }
            } elseif ($request->boolean("remove_{$key}")) {
                $this->settings->deleteFile($key);
                $values[$key] = null;
            }
        }

        if ($values !== []) {
            $this->settings->set($values);
        }

        Activity::record($request->user()->id, 'settings.updated', 'Updated certificate settings');

        return back()->with('success', 'Certificate settings saved.');
    }

    public function admitCard(): Response
    {
        return Inertia::render('Admin/Settings/AdmitCard', [
            'settings' => [
                'logo_url' => $this->settings->url($this->settings->get('admit_card_logo'))
                    ?: $this->settings->url($this->settings->get('favicon'))
                    ?: $this->settings->url($this->settings->get('header_logo')),
                'has_custom_logo' => (bool) $this->settings->get('admit_card_logo'),
                'signature_url' => $this->settings->url($this->settings->get('admit_card_signature'))
                    ?: $this->settings->url($this->settings->get('marksheet_signature')),
                'has_custom_signature' => (bool) $this->settings->get('admit_card_signature'),
            ],
        ]);
    }

    public function updateAdmitCard(Request $request): RedirectResponse
    {
        $request->validate([
            'admit_card_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'admit_card_signature' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
        ], [
            'admit_card_logo.max' => 'The logo may not be larger than 5 MB.',
            'admit_card_signature.max' => 'The signature may not be larger than 5 MB.',
        ]);

        $values = $this->storeOrRemoveFiles($request, ['admit_card_logo', 'admit_card_signature']);

        if ($values !== []) {
            $this->settings->set($values);
        }

        Activity::record($request->user()->id, 'settings.updated', 'Updated admit card settings');

        return back()->with('success', 'Admit card settings saved.');
    }

    public function idCard(): Response
    {
        return Inertia::render('Admin/Settings/IdCard', [
            'settings' => [
                'logo_url' => $this->settings->url($this->settings->get('id_card_logo'))
                    ?: $this->settings->url($this->settings->get('favicon'))
                    ?: $this->settings->url($this->settings->get('header_logo')),
                'has_custom_logo' => (bool) $this->settings->get('id_card_logo'),
                'signature_url' => $this->settings->url($this->settings->get('id_card_signature'))
                    ?: $this->settings->url($this->settings->get('marksheet_signature')),
                'has_custom_signature' => (bool) $this->settings->get('id_card_signature'),
                'tagline' => (string) $this->settings->get('id_card_tagline', ''),
            ],
        ]);
    }

    public function updateIdCard(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_card_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'id_card_signature' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'tagline' => ['nullable', 'string', 'max:120'],
        ], [
            'id_card_logo.max' => 'The logo may not be larger than 5 MB.',
            'id_card_signature.max' => 'The signature may not be larger than 5 MB.',
        ]);

        $values = $this->storeOrRemoveFiles($request, ['id_card_logo', 'id_card_signature']);

        if ($request->exists('tagline')) {
            $values['id_card_tagline'] = trim((string) ($data['tagline'] ?? '')) ?: null;
        }

        if ($values !== []) {
            $this->settings->set($values);
        }

        Activity::record($request->user()->id, 'settings.updated', 'Updated ID card settings');

        return back()->with('success', 'ID card settings saved.');
    }

    /** @param  list<string>  $keys */
    private function storeOrRemoveFiles(Request $request, array $keys): array
    {
        $values = [];

        foreach ($keys as $key) {
            if ($request->hasFile($key)) {
                try {
                    $values[$key] = $this->settings->storeFile($key, $request->file($key));
                } catch (RuntimeException) {
                    throw ValidationException::withMessages([$key => 'This image could not be processed. Try a different file.']);
                }
            } elseif ($request->boolean("remove_{$key}")) {
                $this->settings->deleteFile($key);
                $values[$key] = null;
            }
        }

        return $values;
    }
}
