<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\PackageOrder;
use App\Services\PlatformSms;
use App\Services\SchoolProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $q = PackageOrder::query()->with(['package:id,name', 'school:id,name,slug'])->latest('id');

        if ($status = $request->input('status')) {
            $q->where('status', $status);
        }

        return Inertia::render('Platform/Orders/Index', [
            'orders' => $q->paginate(20)->withQueryString(),
            'filters' => ['status' => $status],
        ]);
    }

    public function approve(PackageOrder $order, SchoolProvisioner $provisioner, PlatformSms $sms): RedirectResponse
    {
        if ($order->school_id) {
            return back()->with('error', 'Order already provisioned.');
        }

        if (! in_array($order->status, ['pending', 'paid'], true)) {
            return back()->with('error', 'Only pending/paid orders can be approved.');
        }

        $order->update(['status' => 'approved', 'paid_at' => $order->paid_at ?: now()]);
        $school = $provisioner->provisionFromOrder($order->fresh('package'));
        $sms->send($order->buyer_phone, "স্কুল চালু হয়েছে। অর্ডার {$order->order_number}। লিংক: ".$school->url());

        return back()->with('success', "School \"{$school->name}\" created at {$school->url()}");
    }

    public function reject(Request $request, PackageOrder $order): RedirectResponse
    {
        $data = $request->validate(['admin_note' => ['nullable', 'string', 'max:1000']]);
        $order->update([
            'status' => 'rejected',
            'admin_note' => $data['admin_note'] ?? $order->admin_note,
        ]);

        return back()->with('success', 'Order rejected.');
    }
}
