<?php

namespace App\Services\Payments;

use App\Models\OnlinePayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** bKash Tokenized Checkout (v1.2.0-beta). */
class BkashGateway extends Gateway
{
    private function base(): string
    {
        return $this->sandbox()
            ? 'https://tokenized.sandbox.bka.sh/v1.2.0-beta/tokenized/checkout'
            : 'https://tokenized.pay.bka.sh/v1.2.0-beta/tokenized/checkout';
    }

    /** id_token is valid for one hour; keep it a little less. */
    private function token(): string
    {
        $key = 'bkash.token.'.md5($this->config['app_key'].($this->sandbox() ? 's' : 'l'));

        return Cache::remember($key, now()->addMinutes(50), function () {
            $res = Http::timeout(30)->withHeaders([
                'username' => $this->config['username'],
                'password' => $this->config['password'],
            ])->acceptJson()->asJson()->post($this->base().'/token/grant', [
                'app_key' => $this->config['app_key'],
                'app_secret' => $this->config['app_secret'],
            ]);

            $token = $res->json('id_token');

            if (! $token) {
                throw new GatewayException('bKash login failed: '.($res->json('statusMessage') ?: $res->json('msg') ?: 'check the bKash credentials'));
            }

            return $token;
        });
    }

    private function api(): \Illuminate\Http\Client\PendingRequest
    {
        return Http::timeout(30)->acceptJson()->asJson()->withHeaders([
            'Authorization' => $this->token(),
            'X-APP-Key' => $this->config['app_key'],
        ]);
    }

    public function initiate(OnlinePayment $payment, array $urls, array $customer): string
    {
        $res = $this->api()->post($this->base().'/create', [
            'mode' => '0011',
            'payerReference' => $customer['phone'] ?: $payment->tran_id,
            'callbackURL' => $urls['success'],
            'amount' => $this->amount($payment),
            'currency' => 'BDT',
            'intent' => 'sale',
            'merchantInvoiceNumber' => $payment->tran_id,
        ]);

        $url = $res->json('bkashURL');

        if (! $url) {
            throw new GatewayException('bKash: '.($res->json('statusMessage') ?: 'could not start the payment.'));
        }

        $payment->update(['gateway_ref' => $res->json('paymentID')]);

        return $url;
    }

    public function verify(OnlinePayment $payment, Request $request): VerifyResult
    {
        $paymentId = (string) ($request->query('paymentID') ?: $payment->gateway_ref);

        if ($request->query('status') && $request->query('status') !== 'success') {
            return new VerifyResult(false, raw: $request->query(), message: $request->query('status') === 'cancel' ? 'Payment was cancelled.' : 'bKash payment failed.');
        }

        $data = $this->api()->post($this->base().'/execute', ['paymentID' => $paymentId])->json() ?? [];

        // Execute can only run once; on retries or timeouts ask for the status instead.
        if (($data['transactionStatus'] ?? null) !== 'Completed') {
            $status = $this->api()->post($this->base().'/payment/status', ['paymentID' => $paymentId])->json() ?? [];
            if (($status['transactionStatus'] ?? null) === 'Completed') {
                $data = $status;
            }
        }

        $ok = ($data['transactionStatus'] ?? null) === 'Completed'
            && ($data['merchantInvoiceNumber'] ?? $payment->tran_id) === $payment->tran_id;

        return new VerifyResult(
            $ok,
            isset($data['amount']) ? (float) $data['amount'] : null,
            $data['trxID'] ?? null,
            $data,
            $ok ? null : 'bKash: '.($data['statusMessage'] ?? 'payment not completed.'),
        );
    }
}
