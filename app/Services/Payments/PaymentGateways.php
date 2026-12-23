<?php

namespace App\Services\Payments;

use App\Models\Activity;
use App\Models\AdmissionApplication;
use App\Models\Donation;
use App\Models\OnlinePayment;
use App\Models\Payment;
use App\Models\Transaction;
use App\Services\InventoryService;
use App\Services\SiteSettings;
use App\Support\FeeFunds;
use App\Support\Serial;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/** Online payment gateways: settings, drivers and recording a verified payment. */
class PaymentGateways
{
    private const SETTING_KEY = 'payment_gateways';

    /**
     * Gateway definitions. `secret` fields are never sent back to the browser.
     *
     * @var array<string, array{label: string, driver: class-string<Gateway>, fields: array<string, array{label: string, secret?: bool, multiline?: bool}>}>
     */
    public const GATEWAYS = [
        'bkash' => [
            'label' => 'bKash',
            'driver' => BkashGateway::class,
            'fields' => [
                'username' => ['label' => 'Username'],
                'password' => ['label' => 'Password', 'secret' => true],
                'app_key' => ['label' => 'App key'],
                'app_secret' => ['label' => 'App secret', 'secret' => true],
            ],
        ],
        'nagad' => [
            'label' => 'Nagad',
            'driver' => NagadGateway::class,
            'fields' => [
                'merchant_id' => ['label' => 'Merchant ID'],
                'merchant_number' => ['label' => 'Merchant number'],
                'public_key' => ['label' => 'Nagad PG public key', 'multiline' => true],
                'private_key' => ['label' => 'Merchant private key', 'secret' => true, 'multiline' => true],
            ],
        ],
        'aamarpay' => [
            'label' => 'aamarPay',
            'driver' => AamarPayGateway::class,
            'fields' => [
                'store_id' => ['label' => 'Store ID'],
                'signature_key' => ['label' => 'Signature key', 'secret' => true],
            ],
        ],
        'sslcommerz' => [
            'label' => 'SSLCommerz',
            'driver' => SslCommerzGateway::class,
            'fields' => [
                'store_id' => ['label' => 'Store ID'],
                'store_password' => ['label' => 'Store password', 'secret' => true],
            ],
        ],
        'eps' => [
            'label' => 'EPS',
            'driver' => EpsGateway::class,
            'fields' => [
                'merchant_id' => ['label' => 'Merchant ID'],
                'store_id' => ['label' => 'Store ID'],
                'username' => ['label' => 'Username'],
                'password' => ['label' => 'Password', 'secret' => true],
                'hash_key' => ['label' => 'Hash key', 'secret' => true],
            ],
        ],
        'surokkhapay' => [
            'label' => 'Surokkha Pay',
            'driver' => SurokkhaPayGateway::class,
            'fields' => [
                'api_key' => ['label' => 'API key'],
                'api_secret' => ['label' => 'API secret', 'secret' => true],
            ],
        ],
    ];

    public function __construct(private readonly SiteSettings $settings) {}

    /** @return array<string, array<string, string|null>> */
    public function all(): array
    {
        $stored = $this->settings->get(self::SETTING_KEY);

        if (! $stored) {
            return [];
        }

        try {
            return json_decode(Crypt::decryptString($stored), true) ?: [];
        } catch (DecryptException) {
            return [];
        }
    }

    /** @param array<string, array<string, string|null>> $config */
    public function save(array $config): void
    {
        $this->settings->set([self::SETTING_KEY => Crypt::encryptString(json_encode($config))]);
    }

    /** @return array<string, string|null> */
    public function config(string $gateway): array
    {
        return $this->all()[$gateway] ?? [];
    }

    public function isReady(string $gateway): bool
    {
        $config = $this->config($gateway);

        if (! isset(self::GATEWAYS[$gateway]) || ($config['enabled'] ?? '0') !== '1') {
            return false;
        }

        foreach (array_keys(self::GATEWAYS[$gateway]['fields']) as $field) {
            if (blank($config[$field] ?? null)) {
                return false;
            }
        }

        return true;
    }

    /** @return list<array{key: string, label: string, sandbox: bool}> */
    public function enabled(): array
    {
        return collect(self::GATEWAYS)
            ->filter(fn ($g, $key) => $this->isReady($key))
            ->map(fn ($g, $key) => ['key' => $key, 'label' => $g['label'], 'sandbox' => ($this->config($key)['sandbox'] ?? '1') === '1'])
            ->values()
            ->all();
    }

    public function driver(string $gateway): Gateway
    {
        $class = self::GATEWAYS[$gateway]['driver'] ?? null;

        if (! $class || ! $this->isReady($gateway)) {
            throw new GatewayException('This payment method is not available.');
        }

        return new $class($this->config($gateway));
    }

    /**
     * Record a verified gateway payment against its invoice exactly once.
     * Returns false when the payment was already recorded earlier.
     */
    public function markPaid(OnlinePayment $online, VerifyResult $result): bool
    {
        return DB::transaction(function () use ($online, $result) {
            $online = OnlinePayment::whereKey($online->id)->lockForUpdate()->first();

            if ($online->status === 'paid') {
                return false;
            }

            $invoice = $online->invoice()->lockForUpdate()->first();
            $amount = min($online->amount, $invoice->due());

            $payment = null;
            if ($amount > 0) {
                $fund = FeeFunds::ensureDefault();
                $payment = Payment::create([
                    'receipt_no' => Serial::next('payments', 'receipt_no', 'RCP-'.date('Y').'-'),
                    'invoice_id' => $invoice->id,
                    'inventory_fund_id' => $fund->id,
                    'amount' => $amount,
                    'method' => $online->gateway,
                    'reference' => mb_substr((string) ($result->bankTranId ?: $online->tran_id), 0, 80),
                    'paid_on' => now()->toDateString(),
                    'received_by' => null,
                    'note' => 'Online payment '.$online->tran_id,
                ]);

                $invoice->refreshTotals();
                app(InventoryService::class)->depositFund($fund, (float) $amount);

                Transaction::create([
                    'type' => 'income',
                    'category' => 'Fees',
                    'amount' => $amount,
                    'date' => now()->toDateString(),
                    'note' => $invoice->invoice_no.' · '.$invoice->student?->name.' · '.self::GATEWAYS[$online->gateway]['label'].' · Fund: '.$fund->name,
                ]);
            }

            $online->update([
                'status' => 'paid',
                'payment_id' => $payment?->id,
                'bank_tran_id' => $result->bankTranId,
                'response' => $result->raw,
                'paid_at' => now(),
            ]);

            if ($online->user_id) {
                Activity::record($online->user_id, 'payment.online', "Paid {$amount} for {$invoice->invoice_no} via ".self::GATEWAYS[$online->gateway]['label'], 'success', $amount);
            }

            return true;
        });
    }

    /** Record a verified admission payment exactly once and complete the application. */
    public function markAdmissionPaid(OnlinePayment $online, VerifyResult $result): bool
    {
        return DB::transaction(function () use ($online, $result) {
            $online = OnlinePayment::whereKey($online->id)->lockForUpdate()->firstOrFail();
            if ($online->status === 'paid') {
                return false;
            }

            $application = AdmissionApplication::whereKey($online->admission_application_id)->lockForUpdate()->firstOrFail();
            $due = max(0, (float) $application->fee_amount - (float) $application->fee_paid);
            $amount = min((float) $online->amount, $due);
            $reference = (string) ($result->bankTranId ?: $online->tran_id);

            $application->update([
                'fee_paid' => (float) $application->fee_paid + $amount,
                'fee_method' => $online->gateway,
                'fee_paid_on' => now()->toDateString(),
                'payment_gateway' => $online->gateway,
                'payment_reference' => mb_substr($reference, 0, 120),
                'completed_at' => (float) $application->fee_paid + $amount + 0.01 >= (float) $application->fee_amount
                    ? now() : $application->completed_at,
            ]);

            if ($amount > 0) {
                Transaction::create([
                    'type' => 'income',
                    'category' => 'Admission Fee',
                    'amount' => $amount,
                    'date' => now()->toDateString(),
                    'note' => $application->ref_no.' · '.$application->name.' · '.self::GATEWAYS[$online->gateway]['label'],
                ]);
            }

            $online->update([
                'status' => 'paid',
                'bank_tran_id' => $result->bankTranId,
                'response' => $result->raw,
                'paid_at' => now(),
            ]);

            if ($online->user_id) {
                Activity::record($online->user_id, 'payment.admission', "Paid {$amount} for {$application->ref_no} via ".self::GATEWAYS[$online->gateway]['label'], 'success', $amount);
            }

            return true;
        });
    }

    /** Record a verified public donation once and add the amount to the collection fund. */
    public function markDonationPaid(OnlinePayment $online, VerifyResult $result): bool
    {
        return DB::transaction(function () use ($online, $result) {
            $online = OnlinePayment::whereKey($online->id)->lockForUpdate()->firstOrFail();
            if ($online->status === 'paid') {
                return false;
            }

            $donation = Donation::whereKey($online->donation_id)->lockForUpdate()->firstOrFail();
            $amount = round((float) $online->amount, 2);
            $fund = FeeFunds::ensureDefault();
            $label = self::GATEWAYS[$online->gateway]['label'] ?? $online->gateway;

            if ($amount > 0) {
                app(InventoryService::class)->depositFund($fund, $amount);
                Transaction::create([
                    'type' => 'income',
                    'category' => 'Donation',
                    'amount' => $amount,
                    'date' => now()->toDateString(),
                    'note' => $donation->name.' · '.$donation->phone.' · '.$label.' · Fund: '.$fund->name,
                ]);
            }

            $donation->update([
                'status' => 'paid',
                'inventory_fund_id' => $fund->id,
                'gateway' => $online->gateway,
                'bank_tran_id' => $result->bankTranId,
                'paid_at' => now(),
            ]);
            $online->update([
                'status' => 'paid',
                'bank_tran_id' => $result->bankTranId,
                'response' => $result->raw,
                'paid_at' => now(),
            ]);

            return true;
        });
    }
}
