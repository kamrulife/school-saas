<?php

namespace App\Http\Controllers;

use App\Models\Donation;
use App\Models\Invoice;
use App\Models\AdmissionApplication;
use App\Models\OnlinePayment;
use App\Services\Payments\GatewayException;
use App\Services\Payments\PaymentGateways;
use App\Services\PortalAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class OnlinePaymentController extends Controller
{
    public function __construct(private readonly PaymentGateways $gateways) {}

    /** Portal: start paying the full due of one invoice. */
    public function pay(Request $request, PortalAccess $access): Response
    {
        $data = $request->validate([
            'invoice_id' => ['required', 'integer', 'exists:invoices,id'],
            'gateway' => ['required', Rule::in(array_keys(PaymentGateways::GATEWAYS))],
        ]);

        $invoice = Invoice::with('student')->findOrFail($data['invoice_id']);
        $student = $access->student($request->user(), $invoice->student_id);
        $due = $invoice->due();

        if ($due <= 0) {
            return back()->with('error', 'This invoice is already paid.');
        }

        if (! $this->gateways->isReady($data['gateway'])) {
            return back()->with('error', 'This payment method is not available right now.');
        }

        $online = OnlinePayment::create([
            'tran_id' => $this->newTranId(),
            'gateway' => $data['gateway'],
            'invoice_id' => $invoice->id,
            'student_id' => $student->id,
            'user_id' => $request->user()->id,
            'amount' => $due,
            'status' => 'pending',
        ]);

        $email = $request->user()->email;

        try {
            $url = $this->gateways->driver($online->gateway)->initiate($online, [
                'success' => route('payments.return', [$online->tran_id, 'success']),
                'fail' => route('payments.return', [$online->tran_id, 'fail']),
                'cancel' => route('payments.return', [$online->tran_id, 'cancel']),
                'ipn' => route('payments.ipn', $online->gateway),
            ], [
                'name' => $student->name,
                'email' => $student->email ?: (str_ends_with($email, '@portal.local') ? 'noreply@example.com' : $email),
                'phone' => $student->guardianPhone() ?: ($student->phone ?: '01700000000'),
                'address' => $student->present_address ?: 'Bangladesh',
                'product' => mb_substr($invoice->invoice_no.' '.$invoice->title, 0, 100),
            ]);
        } catch (Throwable $e) {
            $message = $e instanceof GatewayException ? $e->getMessage() : 'Could not connect to the payment gateway. Please try again.';
            Log::warning('Online payment start failed', ['tran_id' => $online->tran_id, 'error' => $e->getMessage()]);
            $online->update(['status' => 'failed', 'response' => ['_message' => $message]]);

            return back()->with('error', $message);
        }

        return Inertia::location($url);
    }

    /** Public admission: pay the configured application fee before completion. */
    public function admissionPay(Request $request, string $token): Response
    {
        $data = $request->validate([
            'gateway' => ['required', Rule::in(array_keys(PaymentGateways::GATEWAYS))],
        ]);
        $application = AdmissionApplication::where('public_token', $token)->firstOrFail();

        if ($application->isComplete()) {
            return back()->with('error', 'This application is already complete.');
        }
        if (! $this->gateways->isReady($data['gateway'])) {
            return back()->withErrors(['gateway' => 'This payment method is not available right now.']);
        }

        $due = max(0, (float) $application->fee_amount - (float) $application->fee_paid);
        if ($due <= 0) {
            return back()->with('error', 'This application fee is already paid.');
        }

        $online = OnlinePayment::create([
            'tran_id' => $this->newTranId(),
            'gateway' => $data['gateway'],
            'admission_application_id' => $application->id,
            'user_id' => $application->temp_user_id,
            'amount' => $due,
            'status' => 'pending',
        ]);

        try {
            $url = $this->gateways->driver($online->gateway)->initiate($online, [
                'success' => route('payments.return', [$online->tran_id, 'success']),
                'fail' => route('payments.return', [$online->tran_id, 'fail']),
                'cancel' => route('payments.return', [$online->tran_id, 'cancel']),
                'ipn' => route('payments.ipn', $online->gateway),
            ], [
                'name' => $application->name,
                'email' => $application->email ?: 'noreply@example.com',
                'phone' => $application->father_phone ?: '01700000000',
                'address' => $application->present_address ?: 'Bangladesh',
                'product' => mb_substr('Admission fee '.$application->ref_no, 0, 100),
            ]);
        } catch (Throwable $e) {
            $message = $e instanceof GatewayException ? $e->getMessage() : 'Could not connect to the payment gateway. Please try again.';
            Log::warning('Admission payment start failed', ['tran_id' => $online->tran_id, 'error' => $e->getMessage()]);
            $online->update(['status' => 'failed', 'response' => ['_message' => $message]]);

            return back()->withErrors(['gateway' => $message]);
        }

        return Inertia::location($url);
    }

    /**
     * Where the gateway sends the payer back. Runs without the session (cross-site POSTs
     * would otherwise replace the payer's session cookie), then hands over to `done`.
     */
    public function return(Request $request, string $tranId, string $result): RedirectResponse
    {
        $online = OnlinePayment::where('tran_id', $tranId)->first();

        if ($online && ! in_array($online->status, ['paid', 'cancelled'], true)) {
            $this->settle($online, $request, $result);
        }

        return redirect()->route('payments.done', $tranId);
    }

    /** Server-to-server notification (SSLCommerz IPN and similar). */
    public function ipn(Request $request, string $gateway): Response
    {
        $tranId = (string) ($request->input('tran_id')
            ?: $request->input('mer_txnid')
            ?: $request->input('merchantTransactionId')
            ?: data_get($request->all(), 'metadata.order_id'));
        $online = OnlinePayment::where('gateway', $gateway)
            ->where(function ($query) use ($request, $tranId) {
                $query->where('tran_id', $tranId);
                if ($request->filled('invoice_id')) {
                    $query->orWhere('gateway_ref', (string) $request->input('invoice_id'));
                }
            })
            ->first();

        if ($online && ! in_array($online->status, ['paid', 'cancelled'], true)) {
            $this->settle($online, $request, 'success');
        }

        return response('OK');
    }

    /** Back in the browser session: show the outcome on the portal. */
    public function done(string $tranId): RedirectResponse
    {
        $online = OnlinePayment::where('tran_id', $tranId)->firstOrFail();
        if ($online->donation_id) {
            $to = redirect()->route('site.donate.thanks', $online->tran_id);

            return match ($online->status) {
                'paid' => $to->with('success', 'দান গ্রহণ করা হয়েছে। ধন্যবাদ!'),
                'cancelled' => $to->with('error', 'পেমেন্ট বাতিল হয়েছে।'),
                'pending' => $to->with('error', 'পেমেন্ট এখনও নিশ্চিত হয়নি। কিছুক্ষণ পর আবার দেখুন।'),
                default => $to->with('error', $online->response['_message'] ?? 'পেমেন্ট ব্যর্থ হয়েছে।'),
            };
        }
        if ($online->admission_application_id) {
            $application = $online->admissionApplication()->firstOrFail();
            $to = redirect()->route('apply.status', $application->public_token);

            return match ($online->status) {
                'paid' => $to->with('success', 'আবেদন ফি পরিশোধ হয়েছে। নিচ থেকে ফরম প্রিন্ট বা PDF ডাউনলোড করুন।'),
                'cancelled' => $to->with('error', 'পেমেন্ট বাতিল হয়েছে। আবার চেষ্টা করুন।'),
                'pending' => $to->with('error', 'পেমেন্ট এখনও নিশ্চিত হয়নি। নিশ্চিত হলে এই পেজে প্রিন্ট ও PDF অপশন চলে আসবে।'),
                default => $to->with('error', $online->response['_message'] ?? 'পেমেন্ট ব্যর্থ হয়েছে। আবার চেষ্টা করুন।'),
            };
        }

        $to = redirect()->route('portal', ['student_id' => $online->student_id]);

        return match ($online->status) {
            'paid' => $to->with('success', 'Payment of ৳'.number_format($online->amount, 2).' received. Thank you!'),
            'cancelled' => $to->with('error', 'Payment was cancelled.'),
            'pending' => $to->with('error', 'Payment is still being processed. Please check again in a few minutes.'),
            default => $to->with('error', $online->response['_message'] ?? 'Payment failed.'),
        };
    }

    private function settle(OnlinePayment $online, Request $request, string $result): void
    {
        if ($result === 'cancel') {
            $online->update(['status' => 'cancelled', 'response' => $request->except(['val_id'])]);
            $this->syncDonation($online, 'cancelled');

            return;
        }

        try {
            $verified = $this->gateways->driver($online->gateway)->verify($online, $request);
        } catch (Throwable $e) {
            Log::warning('Online payment verify failed', ['tran_id' => $online->tran_id, 'error' => $e->getMessage()]);
            $online->update(['response' => ['_message' => 'Could not confirm the payment yet: '.$e->getMessage()]]);

            return;
        }

        $amountOk = $verified->amount === null || $verified->amount + 0.01 >= $online->amount;

        if ($verified->paid && $amountOk) {
            if ($online->donation_id) {
                $this->gateways->markDonationPaid($online, $verified);
            } elseif ($online->admission_application_id) {
                $this->gateways->markAdmissionPaid($online, $verified);
            } else {
                $this->gateways->markPaid($online, $verified);
            }

            return;
        }

        $awaiting = $verified->pending && $result !== 'fail';
        $status = $awaiting ? 'pending' : ($result === 'fail' || $verified->raw ? 'failed' : 'pending');
        $online->update([
            'status' => $status,
            'response' => [...$verified->raw, '_message' => $amountOk ? ($verified->message ?? 'Payment failed.') : 'Paid amount does not match the invoice.'],
        ]);
        if ($status === 'failed') {
            $this->syncDonation($online, 'failed');
        }
    }

    private function syncDonation(OnlinePayment $online, string $status): void
    {
        if (! $online->donation_id) {
            return;
        }

        Donation::whereKey($online->donation_id)->where('status', 'pending')->update(['status' => $status]);
    }

    /** Ask the gateway again, so a payment that was still pending can complete the application. */
    public function confirm(OnlinePayment $online): void
    {
        if (in_array($online->status, ['paid', 'cancelled'], true) || blank($online->gateway_ref)) {
            return;
        }

        $this->settle($online, Request::create('/'), 'success');
    }

    private function newTranId(): string
    {
        do {
            $id = now()->format('ymdHis').random_int(1000, 9999);
        } while (OnlinePayment::where('tran_id', $id)->exists());

        return $id;
    }
}
