<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\PackageOrder;
use App\Models\School;
use App\Services\Payments\CheckoutPayment;
use App\Services\Payments\GatewayException;
use App\Services\Payments\PaymentGateways;
use App\Services\PlatformGateways;
use App\Services\PlatformSms;
use App\Services\SchoolContext;
use App\Services\SchoolProvisioner;
use App\Services\SslCommerzService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController extends Controller
{
    public function show(Request $request, SchoolContext $schools): Response|RedirectResponse
    {
        $packages = Package::query()->where('is_active', true)->orderBy('sort_order')->get();
        $selected = $packages->firstWhere('slug', $request->query('package'))
            ?? $packages->first();

        return Inertia::render('Saas/Checkout', [
            'packages' => $packages,
            'selected' => $selected,
            'methods' => array_merge(
                [['key' => 'manual', 'label' => 'ম্যানুয়াল / ব্যাংক']],
                app(PlatformGateways::class)->enabled(),
            ),
        ]);
    }

    public function store(Request $request, PlatformGateways $gateways, PlatformSms $sms): RedirectResponse
    {
        $allowed = array_merge(['manual'], array_column($gateways->enabled(), 'key'));
        $data = $request->validate([
            'package_id' => ['required', 'exists:packages,id'],
            'school_name' => ['required', 'string', 'max:160'],
            'school_slug' => ['nullable', 'string', 'max:80', 'alpha_dash'],
            'buyer_name' => ['required', 'string', 'max:120'],
            'buyer_email' => ['required', 'email', 'max:160'],
            'buyer_phone' => ['nullable', 'string', 'max:40'],
            'payment_method' => ['required', 'in:'.implode(',', $allowed)],
        ]);

        $package = Package::query()->where('is_active', true)->findOrFail($data['package_id']);

        if (! empty($data['school_slug']) && School::query()->where('slug', $data['school_slug'])->exists()) {
            return back()->withInput()->withErrors(['school_slug' => 'This subdomain is already taken.']);
        }

        $order = PackageOrder::query()->create([
            'order_number' => PackageOrder::generateOrderNumber(),
            'package_id' => $package->id,
            'school_name' => $data['school_name'],
            'school_slug' => $data['school_slug'] ?: null,
            'buyer_name' => $data['buyer_name'],
            'buyer_email' => $data['buyer_email'],
            'buyer_phone' => $data['buyer_phone'] ?? null,
            'amount' => $package->price,
            'payment_method' => $data['payment_method'],
            'status' => 'pending',
        ]);

        if ($data['payment_method'] === 'manual') {
            $sms->send($order->buyer_phone, "অর্ডার {$order->order_number} গ্রহণ করা হয়েছে। পেমেন্ট নিশ্চিত হলে স্কুল চালু হবে।");

            return redirect()->route('saas.checkout.thanks', $order->order_number)
                ->with('success', 'Request received. We will activate your school after payment confirmation.');
        }

        $ticket = $this->ticket($order);
        try {
            $url = $gateways->driver($data['payment_method'])->initiate($ticket, [
                'success' => route('saas.pay.return', [$order->order_number, 'success']),
                'fail' => route('saas.pay.return', [$order->order_number, 'fail']),
                'cancel' => route('saas.pay.return', [$order->order_number, 'cancel']),
                'ipn' => route('saas.pay.ipn', $data['payment_method']),
            ], [
                'name' => $order->buyer_name,
                'email' => $order->buyer_email,
                'phone' => $order->buyer_phone ?: '01700000000',
                'address' => 'Bangladesh',
                'product' => $package->name.' Package',
            ]);
        } catch (\Throwable $e) {
            $message = $e instanceof GatewayException ? $e->getMessage() : 'পেমেন্ট গেটওয়েতে যোগাযোগ করা যায়নি।';
            Log::warning('SaaS checkout start failed', ['order' => $order->order_number, 'error' => $e->getMessage()]);
            $order->update(['status' => 'failed', 'admin_note' => $message]);

            return back()->withInput()->withErrors(['payment_method' => $message]);
        }

        $order->update([
            'gateway_ref' => $ticket->gateway_ref,
            'meta' => ['gateway_ref' => $ticket->gateway_ref],
        ]);

        return Inertia::location($url);
    }

    public function gatewayReturn(Request $request, string $orderNumber, string $result, PlatformGateways $gateways, SchoolProvisioner $provisioner, PlatformSms $sms): RedirectResponse
    {
        $order = PackageOrder::query()->with('package')->where('order_number', $orderNumber)->first();
        if (! $order) {
            return redirect()->route('saas.pricing')->with('error', 'Order not found.');
        }

        if ($order->school_id) {
            return redirect()->route('saas.checkout.thanks', $order->order_number);
        }

        if (in_array($result, ['fail', 'cancel'], true)) {
            $order->update(['status' => 'failed']);

            return redirect()->route('saas.pricing')->with('error', $result === 'cancel' ? 'পেমেন্ট বাতিল হয়েছে।' : 'পেমেন্ট ব্যর্থ হয়েছে।');
        }

        return $this->settleOrder($order, $request, $gateways, $provisioner, $sms, true);
    }

    public function gatewayIpn(Request $request, string $gateway, PlatformGateways $gateways, SchoolProvisioner $provisioner, PlatformSms $sms): \Illuminate\Http\Response
    {
        if (! isset(PaymentGateways::GATEWAYS[$gateway])) {
            return response('unknown', 404);
        }

        $tran = (string) ($request->input('tran_id')
            ?: $request->input('mer_txnid')
            ?: $request->input('merchantTransactionId')
            ?: $request->input('merchantInvoiceNumber')
            ?: $request->input('order_id')
            ?: data_get($request->all(), 'metadata.order_id'));

        $order = $tran !== ''
            ? PackageOrder::query()->with('package')->where('order_number', $tran)->first()
            : null;

        if (! $order && $request->filled('invoice_id')) {
            $order = PackageOrder::query()->with('package')
                ->where('payment_method', $gateway)
                ->where('gateway_ref', (string) $request->input('invoice_id'))
                ->first();
        }
        if (! $order && $request->filled('paymentID')) {
            $order = PackageOrder::query()->with('package')
                ->where('gateway_ref', (string) $request->input('paymentID'))
                ->first();
        }

        if ($order && ! $order->school_id && $order->status === 'pending') {
            try {
                $this->settleOrder($order, $request, $gateways, $provisioner, $sms, false);
            } catch (\Throwable $e) {
                Log::warning('[SaaS IPN] '.$e->getMessage());
            }
        }

        return response('OK', 200);
    }

    private function ticket(PackageOrder $order): CheckoutPayment
    {
        $ticket = new CheckoutPayment;
        $ticket->forceFill([
            'tran_id' => $order->order_number,
            'amount' => (float) $order->amount,
            'gateway' => $order->payment_method,
            'gateway_ref' => $order->gateway_ref,
            'status' => $order->status,
        ]);
        $ticket->exists = true;

        return $ticket;
    }

    private function settleOrder(PackageOrder $order, Request $request, PlatformGateways $gateways, SchoolProvisioner $provisioner, PlatformSms $sms, bool $redirect): RedirectResponse|\Illuminate\Http\Response
    {
        if (! isset(PaymentGateways::GATEWAYS[$order->payment_method]) || ! $gateways->isReady($order->payment_method)) {
            return $redirect
                ? redirect()->route('saas.pricing')->with('error', 'Payment method is not available.')
                : response('unavailable', 422);
        }

        try {
            $result = $gateways->driver($order->payment_method)->verify($this->ticket($order), $request);
        } catch (GatewayException $e) {
            return $redirect
                ? redirect()->route('saas.pricing')->with('error', $e->getMessage())
                : response('invalid', 400);
        }

        if ($result->pending || ! $result->paid) {
            return $redirect
                ? redirect()->route('saas.pricing')->with('error', $result->message ?: 'পেমেন্ট এখনও নিশ্চিত হয়নি।')
                : response($result->pending ? 'pending' : 'invalid', $result->pending ? 202 : 400);
        }

        $order->update([
            'status' => 'paid',
            'paid_at' => now(),
            'gateway_ref' => $result->bankTranId ?: $order->gateway_ref,
        ]);
        $school = $provisioner->provisionFromOrder($order->fresh('package'));
        $sms->send($order->buyer_phone, "স্কুল চালু হয়েছে। অর্ডার {$order->order_number}। লিংক: ".$school->url());

        return $redirect
            ? redirect()->route('saas.checkout.thanks', $order->order_number)
            : response('ok', 200);
    }

    public function thanks(string $orderNumber): Response
    {
        $order = PackageOrder::query()->with('package', 'school')->where('order_number', $orderNumber)->firstOrFail();

        return Inertia::render('Saas/Thanks', [
            'order' => $order,
            'school_url' => $order->school?->url(),
            'credentials' => [
                'username' => $order->meta['owner_username'] ?? null,
                'password' => $order->meta['temp_password'] ?? null,
            ],
        ]);
    }

    public function sslSuccess(Request $request, SslCommerzService $ssl, SchoolProvisioner $provisioner): RedirectResponse
    {
        return $this->finalizeSsl($request, $ssl, $provisioner, true);
    }

    public function sslFail(Request $request): RedirectResponse
    {
        $tran = (string) $request->input('tran_id', '');
        if ($tran) {
            PackageOrder::query()->where('order_number', $tran)->where('status', 'pending')
                ->update(['status' => 'failed']);
        }

        return redirect()->route('saas.pricing')->with('error', 'Payment failed or was cancelled.');
    }

    public function sslCancel(Request $request): RedirectResponse
    {
        return $this->sslFail($request);
    }

    public function sslIpn(Request $request, SslCommerzService $ssl, SchoolProvisioner $provisioner): \Illuminate\Http\Response
    {
        try {
            $this->finalizeSsl($request, $ssl, $provisioner, false);
        } catch (\Throwable $e) {
            Log::warning('[SSLCommerz IPN] '.$e->getMessage());
        }

        return response('IPN received', 200);
    }

    private function finalizeSsl(Request $request, SslCommerzService $ssl, SchoolProvisioner $provisioner, bool $redirect): RedirectResponse|\Illuminate\Http\Response
    {
        $tran = (string) ($request->input('tran_id') ?: $request->input('tranid'));
        $valId = (string) $request->input('val_id', '');
        $order = PackageOrder::query()->with('package')->where('order_number', $tran)->first();

        if (! $order) {
            return $redirect
                ? redirect()->route('saas.pricing')->with('error', 'Order not found.')
                : response('missing', 404);
        }

        if ($order->school_id) {
            return $redirect
                ? redirect()->route('saas.checkout.thanks', $order->order_number)
                : response('ok', 200);
        }

        $validation = $valId !== ''
            ? $ssl->validate($valId, (float) $order->amount)
            : ['valid' => false];

        // Sandbox / permissive: also accept status VALID from callback when configured
        $status = strtoupper((string) $request->input('status', ''));
        if (! ($validation['valid'] ?? false) && in_array($status, ['VALID', 'VALIDATED'], true) && $ssl->isSandbox()) {
            $validation['valid'] = true;
        }

        if (! ($validation['valid'] ?? false)) {
            $order->update(['status' => 'failed']);

            return $redirect
                ? redirect()->route('saas.pricing')->with('error', 'Payment validation failed.')
                : response('invalid', 400);
        }

        $order->update([
            'status' => 'paid',
            'paid_at' => now(),
            'gateway_ref' => $valId ?: $order->gateway_ref,
        ]);

        $provisioner->provisionFromOrder($order->fresh('package'));

        return $redirect
            ? redirect()->route('saas.checkout.thanks', $order->order_number)
            : response('ok', 200);
    }
}
