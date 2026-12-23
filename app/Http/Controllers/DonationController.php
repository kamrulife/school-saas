<?php

namespace App\Http\Controllers;

use App\Models\Donation;
use App\Models\InventoryFund;
use App\Models\OnlinePayment;
use App\Services\Payments\GatewayException;
use App\Services\Payments\PaymentGateways;
use App\Support\FeeFunds;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Throwable;

class DonationController extends Controller
{
    public function __construct(private readonly PaymentGateways $gateways) {}

    public function index(): Response
    {
        $rows = Donation::with('fund:id,name')->latest()->limit(300)->get();
        $paid = $rows->where('status', 'paid');
        $fundId = FeeFunds::defaultId();
        $fund = $fundId ? InventoryFund::query()->find($fundId) : null;

        return Inertia::render('Admin/Donations/Index', [
            'summary' => [
                'count' => $rows->count(),
                'paid' => $paid->count(),
                'pending' => $rows->where('status', 'pending')->count(),
                'amount' => round($paid->sum('amount'), 2),
                'fund' => $fund?->name ?: 'Fee collection',
            ],
            'rows' => $rows->map(fn (Donation $row) => [
                'id' => $row->id,
                'name' => $row->name,
                'phone' => $row->phone,
                'amount' => $row->amount,
                'note' => $row->note,
                'status' => $row->status,
                'gateway' => PaymentGateways::GATEWAYS[$row->gateway]['label'] ?? ($row->gateway ?: '—'),
                'fund' => $row->fund?->name ?: '—',
                'tran_id' => $row->tran_id,
                'bank_tran_id' => $row->bank_tran_id,
                'created_at' => $row->created_at?->format('d M Y, h:i A'),
                'paid_at' => $row->paid_at?->format('d M Y, h:i A'),
            ])->values(),
        ]);
    }

    public function thanks(string $tranId): Response
    {
        $donation = Donation::where('tran_id', $tranId)->firstOrFail();

        return Inertia::render('Site/DonateThanks', [
            'title' => 'দান',
            'donation' => [
                'name' => $donation->name,
                'amount' => $donation->amount,
                'status' => $donation->status,
                'tran_id' => $donation->tran_id,
            ],
        ]);
    }

    public function start(Request $request): HttpResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{6,20}$/'],
            'amount' => ['required', 'numeric', 'min:10', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:300'],
            'gateway' => ['required', Rule::in(array_keys(PaymentGateways::GATEWAYS))],
        ], [
            'name.required' => 'নাম লিখুন।',
            'phone.required' => 'মোবাইল নম্বর লিখুন।',
            'phone.regex' => 'সঠিক মোবাইল নম্বর লিখুন।',
            'amount.required' => 'টাকার পরিমাণ লিখুন।',
            'amount.min' => 'কমপক্ষে ১০ টাকা দান করা যাবে।',
            'gateway.required' => 'একটি পেমেন্ট মাধ্যম বেছে নিন।',
        ]);

        if (! $this->gateways->isReady($data['gateway'])) {
            return back()->withErrors(['gateway' => 'এই পেমেন্ট মাধ্যম এখন চালু নেই।']);
        }

        $amount = round((float) $data['amount'], 2);
        $donation = Donation::create([
            'name' => trim($data['name']),
            'phone' => trim($data['phone']),
            'amount' => $amount,
            'note' => trim((string) ($data['note'] ?? '')) ?: null,
            'status' => 'pending',
            'gateway' => $data['gateway'],
        ]);
        $online = OnlinePayment::create([
            'tran_id' => $this->newTranId(),
            'gateway' => $data['gateway'],
            'donation_id' => $donation->id,
            'amount' => $amount,
            'status' => 'pending',
        ]);
        $donation->update(['tran_id' => $online->tran_id]);

        try {
            $url = $this->gateways->driver($online->gateway)->initiate($online, [
                'success' => route('payments.return', [$online->tran_id, 'success']),
                'fail' => route('payments.return', [$online->tran_id, 'fail']),
                'cancel' => route('payments.return', [$online->tran_id, 'cancel']),
                'ipn' => route('payments.ipn', $online->gateway),
            ], [
                'name' => $donation->name,
                'email' => 'noreply@example.com',
                'phone' => preg_replace('/\D+/', '', $donation->phone) ?: '01700000000',
                'address' => 'Bangladesh',
                'product' => 'Donation',
            ]);
        } catch (Throwable $e) {
            $message = $e instanceof GatewayException ? $e->getMessage() : 'পেমেন্ট গেটওয়েতে যোগাযোগ করা যায়নি। আবার চেষ্টা করুন।';
            Log::warning('Donation payment start failed', ['tran_id' => $online->tran_id, 'error' => $e->getMessage()]);
            $online->update(['status' => 'failed', 'response' => ['_message' => $message]]);
            $donation->update(['status' => 'failed']);

            return back()->withErrors(['gateway' => $message]);
        }

        return Inertia::location($url);
    }

    private function newTranId(): string
    {
        do {
            $id = 'DN'.now()->format('ymdHis').random_int(1000, 9999);
        } while (OnlinePayment::where('tran_id', $id)->exists());

        return $id;
    }
}
