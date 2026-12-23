<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Services\SiteSettings;
use App\Services\ZoomService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Inertia\Inertia;
use Inertia\Response;

class ZoomSettingsController extends Controller
{
    public function __construct(
        private readonly SiteSettings $settings,
        private readonly ZoomService $zoom,
    ) {}

    public function edit(): Response
    {
        return Inertia::render('Admin/Integrations/Zoom', [
            'settings' => [
                'account_id' => $this->zoom->accountId() ?? '',
                'client_id' => $this->zoom->clientId() ?? '',
                'client_secret' => $this->zoom->clientSecret() ?? '',
                'timezone' => $this->zoom->timezone(),
            ],
            'configured' => $this->zoom->isConfigured(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'account_id' => ['required', 'string', 'max:120'],
            'client_id' => ['required', 'string', 'max:255'],
            'client_secret' => ['required', 'string', 'max:255'],
            'timezone' => ['nullable', 'string', 'max:80'],
        ]);

        $this->settings->set([
            'zoom_account_id' => trim($data['account_id']),
            'zoom_client_id' => Crypt::encryptString(trim($data['client_id'])),
            'zoom_client_secret' => Crypt::encryptString(trim($data['client_secret'])),
            'zoom_timezone' => trim((string) ($data['timezone'] ?? '')) ?: 'Asia/Dhaka',
        ]);

        $this->zoom->clearTokenCache();

        Activity::record($request->user()->id, 'zoom.settings', 'Updated Zoom API credentials');

        return back()->with('success', 'Zoom API settings saved.');
    }

    public function test(): RedirectResponse
    {
        if (! $this->zoom->isConfigured()) {
            return back()->with('error', 'Save Zoom Account ID, Client ID and Client Secret first.');
        }

        $result = $this->zoom->testConnection();

        return $result['ok']
            ? back()->with('success', $result['message'])
            : back()->with('error', 'Zoom test failed: '.$result['message']);
    }
}
