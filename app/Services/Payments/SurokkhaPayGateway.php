<?php

namespace App\Services\Payments;

use App\Models\OnlinePayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/** Surokkha Pay (surokkhait.com) hosted checkout. */
class SurokkhaPayGateway extends Gateway
{
    private const BASE = 'https://surokkhait.com/api/surokkha-pay/v1';

    public function initiate(OnlinePayment $payment, array $urls, array $customer): string
    {
        $res = Http::timeout(30)->acceptJson()->asJson()
            ->withHeaders($this->headers())
            ->post(self::BASE.'/create-payment', [
                'amount' => (float) $this->amount($payment),
                'full_name' => $customer['name'],
                'email' => $customer['email'],
                'redirect_url' => $urls['success'],
                'cancel_url' => $urls['cancel'],
                'webhook_url' => $urls['ipn'],
                'metadata' => ['order_id' => $payment->tran_id],
            ]);

        $url = $res->json('payment_url') ?: $res->json('data.payment_url');
        if (! $res->json('success') || ! $url) {
            throw new GatewayException('Surokkha Pay: '.($res->json('message') ?: 'could not start the payment.'));
        }

        $invoiceId = $res->json('invoice_id') ?: $res->json('data.invoice_id');
        if ($invoiceId) {
            $payment->update(['gateway_ref' => (string) $invoiceId]);
        }

        return $url;
    }

    public function verify(OnlinePayment $payment, Request $request): VerifyResult
    {
        $this->assertWebhookSignature($request);

        $invoiceId = (string) ($request->input('invoice_id') ?: $payment->gateway_ref);
        if ($invoiceId === '') {
            return new VerifyResult(false, raw: $request->all(), message: 'Surokkha Pay invoice was not returned.');
        }

        $data = Http::timeout(30)->acceptJson()->asJson()
            ->withHeaders($this->headers())
            ->post(self::BASE.'/verify-payment', ['invoice_id' => $invoiceId])
            ->json() ?? [];

        $status = strtoupper((string) ($data['status'] ?? data_get($data, 'data.status')));
        $paid = $status === 'COMPLETED';
        $pending = in_array($status, ['PENDING', 'PROCESSING', 'INITIATED'], true);
        $amount = $data['amount'] ?? data_get($data, 'data.amount');

        if ($paid && ! $payment->gateway_ref) {
            $payment->update(['gateway_ref' => $invoiceId]);
        }

        return new VerifyResult(
            $paid,
            $amount !== null ? (float) $amount : null,
            $invoiceId,
            $data,
            $paid ? null : 'Surokkha Pay reports the payment as '.($status ?: 'not completed').'.',
            $pending,
        );
    }

    /** @return array<string, string> */
    private function headers(): array
    {
        return [
            'X-API-KEY' => (string) $this->config['api_key'],
            'X-API-SECRET' => (string) $this->config['api_secret'],
        ];
    }

    private function assertWebhookSignature(Request $request): void
    {
        $signature = (string) $request->header('X-Surokkhapay-Signature', '');
        if ($signature === '') {
            return;
        }

        $valid = hash_equals(hash_hmac('sha256', $request->getContent(), (string) $this->config['api_secret']), $signature);
        if (! $valid) {
            throw new GatewayException('Surokkha Pay webhook signature is invalid.');
        }
    }
}
