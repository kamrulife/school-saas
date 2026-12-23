<?php

namespace App\Services\Payments;

use App\Models\OnlinePayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AamarPayGateway extends Gateway
{
    private function base(): string
    {
        return $this->sandbox() ? 'https://sandbox.aamarpay.com' : 'https://secure.aamarpay.com';
    }

    public function initiate(OnlinePayment $payment, array $urls, array $customer): string
    {
        $res = Http::timeout(30)->asJson()->post($this->base().'/jsonpost.php', [
            'store_id' => $this->config['store_id'],
            'signature_key' => $this->config['signature_key'],
            'tran_id' => $payment->tran_id,
            'amount' => $this->amount($payment),
            'currency' => 'BDT',
            'desc' => $customer['product'],
            'cus_name' => $customer['name'],
            'cus_email' => $customer['email'],
            'cus_phone' => $customer['phone'],
            'cus_add1' => $customer['address'],
            'cus_city' => 'Dhaka',
            'cus_country' => 'Bangladesh',
            'success_url' => $urls['success'],
            'fail_url' => $urls['fail'],
            'cancel_url' => $urls['cancel'],
            'type' => 'json',
        ]);

        $url = $res->json('payment_url');

        if (! $url) {
            $error = $res->json();
            throw new GatewayException(is_array($error) ? (string) collect($error)->flatten()->first() : 'aamarPay did not start the payment.');
        }

        return $url;
    }

    public function verify(OnlinePayment $payment, Request $request): VerifyResult
    {
        $res = Http::timeout(30)->get($this->base().'/api/v1/trxcheck/request.php', [
            'request_id' => $payment->tran_id,
            'store_id' => $this->config['store_id'],
            'signature_key' => $this->config['signature_key'],
            'type' => 'json',
        ]);

        $data = $res->json() ?? [];
        $ok = ($data['pay_status'] ?? '') === 'Successful' && ($data['mer_txnid'] ?? null) === $payment->tran_id;

        return new VerifyResult(
            $ok,
            isset($data['amount']) ? (float) $data['amount'] : null,
            $data['pg_txnid'] ?? ($data['bank_trxid'] ?? null),
            $data,
            $ok ? null : 'aamarPay reports the payment as '.($data['pay_status'] ?? 'not completed').'.',
        );
    }
}
