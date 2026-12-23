<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\Payments\PaymentGateways;
use App\Services\PlatformGateways;
use App\Services\PlatformSms;
use App\Services\SettingPlatform;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Inertia\Inertia;
use Inertia\Response;

class BillingSettingsController extends Controller
{
    public function edit(PlatformGateways $gateways, PlatformSms $sms): Response
    {
        return Inertia::render('Platform/BillingSettings', [
            'gateways' => $gateways->form(),
            'sms' => [
                'enabled' => SettingPlatform::get('saas_sms_enabled', '0') === '1',
                'saved' => $sms->hasKey(),
                'configured' => $sms->enabled(),
            ],
        ]);
    }

    public function update(Request $request, PlatformGateways $gateways): RedirectResponse
    {
        $key = (string) $request->input('gateway');
        abort_unless(isset(PaymentGateways::GATEWAYS[$key]), 404);

        $def = PaymentGateways::GATEWAYS[$key];
        $rules = ['enabled' => ['boolean'], 'sandbox' => ['boolean']];
        foreach ($def['fields'] as $name => $field) {
            $rules["fields.{$name}"] = ['nullable', 'string', ($field['multiline'] ?? false) ? 'max:8000' : 'max:255'];
        }
        $data = $request->validate($rules);

        $all = $gateways->all();
        $config = $all[$key] ?? [];
        $config['enabled'] = $request->boolean('enabled') ? '1' : '0';
        $config['sandbox'] = $request->boolean('sandbox') ? '1' : '0';

        foreach ($def['fields'] as $name => $field) {
            $value = trim((string) ($data['fields'][$name] ?? ''));
            if (($field['secret'] ?? false) && $value === '') {
                continue;
            }
            $config[$name] = $value === '' ? null : $value;
        }

        $all[$key] = $config;
        $gateways->save($all);

        if ($config['enabled'] === '1' && ! $gateways->isReady($key)) {
            return back()->with('error', "{$def['label']} সেভ হয়েছে, কিন্তু সব ঘর পূরণ না হওয়া পর্যন্ত চেকআউটে দেখাবে না।");
        }

        return back()->with('success', "{$def['label']} সেভ হয়েছে।");
    }

    public function toggle(Request $request, PlatformGateways $gateways): RedirectResponse
    {
        $data = $request->validate([
            'gateway' => ['required', 'in:'.implode(',', array_keys(PaymentGateways::GATEWAYS))],
            'enabled' => ['sometimes', 'boolean'],
            'sandbox' => ['sometimes', 'boolean'],
        ]);

        $key = $data['gateway'];
        $label = PaymentGateways::GATEWAYS[$key]['label'];
        $all = $gateways->all();

        foreach (['enabled', 'sandbox'] as $flag) {
            if (array_key_exists($flag, $data)) {
                $all[$key][$flag] = $data[$flag] ? '1' : '0';
            }
        }
        $gateways->save($all);

        if (($data['enabled'] ?? false) && ! $gateways->isReady($key)) {
            return back()->with('error', "{$label} চালু আছে, কিন্তু সব তথ্য পূরণ না হলে চেকআউটে দেখাবে না।");
        }

        return back()->with('success', "{$label} আপডেট হয়েছে।");
    }

    public function updateSms(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'api_key' => ['nullable', 'string', 'max:255'],
            'enabled' => ['boolean'],
        ]);

        $key = trim((string) ($data['api_key'] ?? ''));
        $payload = ['saas_sms_enabled' => $request->boolean('enabled') ? '1' : '0'];

        if ($key !== '') {
            $payload['saas_sms_api_key'] = Crypt::encryptString($key);
        } elseif ($request->boolean('enabled') && ! app(PlatformSms::class)->hasKey()) {
            return back()->withErrors(['api_key' => 'Surokkhait API key দিন।']);
        }

        SettingPlatform::set($payload);

        return back()->with('success', 'এসএমএস গেটওয়ে সেভ হয়েছে।');
    }

    public function testSms(Request $request, PlatformSms $sms): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s]{10,20}$/'],
        ]);

        if (! $sms->enabled()) {
            return back()->withErrors(['phone' => 'আগে API key সেভ করে SMS চালু করুন।']);
        }

        [$status, $message] = $sms->send($data['phone'], 'স্কুল সফটওয়্যার SaaS SMS টেস্ট।');

        return $status === 'sent'
            ? back()->with('success', 'টেস্ট SMS পাঠানো হয়েছে।')
            : back()->withErrors(['phone' => $message]);
    }
}
