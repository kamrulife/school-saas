<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\DeviceAttendance;
use App\Services\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceDeviceController extends Controller
{
    public function __construct(private readonly SiteSettings $settings) {}

    public function edit(): Response
    {
        $base = rtrim((string) config('app.url'), '/');

        $todayCount = DeviceAttendance::query()->whereDate('date', now()->toDateString())->count();
        $lastPunch = DeviceAttendance::query()->latest('updated_at')->first();

        return Inertia::render('Admin/Integrations/AttendanceDevice', [
            'connection' => [
                'enabled' => ($this->settings->get('zkteco_enabled') ?? '1') !== '0',
                'device_sn' => (string) ($this->settings->get('zkteco_device_sn') ?? ''),
                'api_url' => $base.'/api/zkteco/iclock/cdata',
                'iclock_url' => $base.'/iclock/cdata',
                'alt_url' => $base.'/zkteco/iclock/cdata',
            ],
            'stats' => [
                'today_punches' => $todayCount,
                'last_punch_at' => $lastPunch?->updated_at?->toDateTimeString(),
                'last_pin' => $lastPunch?->user_id,
                'last_device' => $lastPunch?->device_sn,
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => ['boolean'],
            'device_sn' => ['nullable', 'string', 'max:80'],
        ]);

        $this->settings->set([
            'zkteco_enabled' => ($data['enabled'] ?? false) ? '1' : '0',
            'zkteco_device_sn' => trim((string) ($data['device_sn'] ?? '')) ?: null,
        ]);

        Activity::record($request->user()->id, 'zkteco.settings', 'Updated attendance device API settings');

        return back()->with('success', 'Attendance device API settings saved.');
    }
}
