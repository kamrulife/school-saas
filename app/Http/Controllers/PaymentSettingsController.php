<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\OnlinePayment;
use App\Services\Payments\PaymentGateways;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PaymentSettingsController extends Controller
{
    public function __construct(private readonly PaymentGateways $gateways) {}

    public function edit(): Response
    {
        $all = $this->gateways->all();

        $gateways = collect(PaymentGateways::GATEWAYS)->map(function ($def, $key) use ($all) {
            $config = $all[$key] ?? [];

            return [
                'key' => $key,
                'label' => $def['label'],
                'enabled' => ($config['enabled'] ?? '0') === '1',
                'sandbox' => ($config['sandbox'] ?? '1') === '1',
                'ready' => $this->gateways->isReady($key),
                'fields' => collect($def['fields'])->map(fn ($f, $name) => [
                    'name' => $name,
                    'label' => $f['label'],
                    'secret' => (bool) ($f['secret'] ?? false),
                    'multiline' => (bool) ($f['multiline'] ?? false),
                    'value' => (string) ($config[$name] ?? ''),
                    'saved' => filled($config[$name] ?? null),
                ])->values(),
            ];
        })->values();

        $recent = OnlinePayment::with(['student:id,name,student_uid', 'invoice:id,invoice_no'])
            ->latest()->limit(50)->get()
            ->map(fn (OnlinePayment $p) => [
                'id' => $p->id,
                'tran_id' => $p->tran_id,
                'gateway' => PaymentGateways::GATEWAYS[$p->gateway]['label'] ?? $p->gateway,
                'gateway_key' => $p->gateway,
                'student' => $p->student?->name,
                'invoice_no' => $p->invoice?->invoice_no,
                'amount' => $p->amount,
                'status' => $p->status,
                'bank_tran_id' => $p->bank_tran_id,
                'message' => $p->status === 'paid' ? null : ($p->response['_message'] ?? null),
                'created_at' => $p->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Admin/Settings/Payments', [
            'gateways' => $gateways,
            'recent' => $recent,
            'callbackBase' => url('/pay'),
        ]);
    }

    /** Turn one gateway on or off (or switch test/live) without touching its credentials. */
    public function toggle(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'gateway' => ['required', 'in:'.implode(',', array_keys(PaymentGateways::GATEWAYS))],
            'enabled' => ['sometimes', 'boolean'],
            'sandbox' => ['sometimes', 'boolean'],
        ]);

        $key = $data['gateway'];
        $label = PaymentGateways::GATEWAYS[$key]['label'];
        $all = $this->gateways->all();

        foreach (['enabled', 'sandbox'] as $flag) {
            if (array_key_exists($flag, $data)) {
                $all[$key][$flag] = $data[$flag] ? '1' : '0';
            }
        }
        $this->gateways->save($all);

        Activity::record($request->user()->id, 'payments.settings', "Changed {$label} switches");

        if (($data['enabled'] ?? false) && ! $this->gateways->isReady($key)) {
            return back()->with('error', "{$label} is switched on, but stays hidden until every credential is filled in.");
        }

        if (array_key_exists('enabled', $data)) {
            return back()->with('success', $label.($data['enabled'] ? ' turned on.' : ' turned off.'));
        }

        return back()->with('success', $label.' is now in '.($data['sandbox'] ? 'test (sandbox)' : 'live').' mode.');
    }

    public function update(Request $request): RedirectResponse
    {
        $key = $request->input('gateway');
        abort_unless(isset(PaymentGateways::GATEWAYS[$key]), 404);

        $def = PaymentGateways::GATEWAYS[$key];
        $rules = ['enabled' => ['boolean'], 'sandbox' => ['boolean']];
        foreach ($def['fields'] as $name => $field) {
            $rules["fields.{$name}"] = ['nullable', 'string', ($field['multiline'] ?? false) ? 'max:5000' : 'max:255'];
        }
        $data = $request->validate($rules);

        $all = $this->gateways->all();
        $config = $all[$key] ?? [];
        $config['enabled'] = $request->boolean('enabled') ? '1' : '0';
        $config['sandbox'] = $request->boolean('sandbox') ? '1' : '0';

        foreach (array_keys($def['fields']) as $name) {
            $value = trim((string) ($data['fields'][$name] ?? ''));
            $config[$name] = $value === '' ? null : $value;
        }

        $all[$key] = $config;
        $this->gateways->save($all);

        if ($config['enabled'] === '1' && ! $this->gateways->isReady($key)) {
            return back()->with('error', "{$def['label']} saved, but it stays off until every field is filled in.");
        }

        Activity::record($request->user()->id, 'payments.settings', "Updated {$def['label']} payment settings");

        return back()->with('success', "{$def['label']} settings saved.");
    }
}
