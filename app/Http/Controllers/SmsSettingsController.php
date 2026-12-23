<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Services\SiteSettings;
use App\Services\SmsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SmsSettingsController extends Controller
{
    public function __construct(private readonly SiteSettings $settings, private readonly SmsService $sms) {}

    public function edit(): Response
    {
        return Inertia::render('Admin/Sms/Settings', [
            'settings' => [
                'gateway' => $this->sms->gateway(),
                'api_key' => $this->sms->apiKey() ?? '',
            ],
            'configured' => $this->sms->isConfigured(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'gateway' => ['required', Rule::in(SmsService::GATEWAYS)],
            'api_key' => ['nullable', 'string', 'max:255', Rule::requiredIf($request->input('gateway') === 'surokkhait')],
        ], [
            'api_key.required' => 'Enter your Surokkhait API key.',
        ]);

        $apiKey = trim((string) ($data['api_key'] ?? ''));
        $values = [
            'sms_gateway' => $data['gateway'],
        ];

        if ($apiKey !== '') {
            $values['sms_api_key'] = Crypt::encryptString($apiKey);
        } elseif ($data['gateway'] === 'surokkhait' && ! $this->sms->apiKey()) {
            return back()->withErrors(['api_key' => 'Enter your Surokkhait API key.'])->withInput();
        }

        $this->settings->set($values);

        Activity::record($request->user()->id, 'sms.settings', 'Updated Surokkhait SMS gateway settings');

        return back()->with('success', 'SMS settings saved.');
    }

    public function toggle(Request $request): RedirectResponse
    {
        $enabled = $request->validate(['enabled' => ['required', 'boolean']])['enabled'];

        if ($enabled && ! $this->sms->apiKey()) {
            return back()->with('error', 'Save the Surokkhait API key first.');
        }

        $this->settings->set(['sms_gateway' => $enabled ? 'surokkhait' : 'none']);

        Activity::record($request->user()->id, 'sms.settings', $enabled ? 'Turned SMS gateway on' : 'Turned SMS gateway off');

        return back()->with('success', $enabled ? 'SMS gateway turned on. SMS will be sent via Surokkhait.' : 'SMS gateway turned off. SMS are only saved in the outbox.');
    }

    public function test(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s]{10,20}$/'],
        ]);

        if (! $this->sms->isConfigured()) {
            return back()->withErrors(['phone' => 'Save the Surokkhait API key first.']);
        }

        $log = $this->sms->send($data['phone'], 'Test SMS from '.($this->settings->get('site_name') ?: config('app.name')).'.', 'manual', null, $request->user()->id);

        return $log->status === 'sent'
            ? back()->with('success', 'Test SMS sent to '.$log->recipient.'.')
            : back()->withErrors(['phone' => 'Surokkhait error: '.$log->response]);
    }
}
