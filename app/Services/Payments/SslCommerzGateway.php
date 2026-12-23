<?php

namespace App\Services\Payments;

use App\Models\OnlinePayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class SslCommerzGateway extends Gateway
{
    private function base(): string
    {
        return $this->sandbox() ? 'https://sandbox.sslcommerz.com' : 'https://securepay.sslcommerz.com';
    }

    public function initiate(OnlinePayment $payment, array $urls, array $customer): string
    {
        $res = Http::timeout(30)->asForm()->post($this->base().'/gwprocess/v4/api.php', [
            'store_id' => $this->config['store_id'],
            'store_passwd' => $this->config['store_password'],
            'total_amount' => $this->amount($payment),
            'currency' => 'BDT',
            'tran_id' => $payment->tran_id,
            'success_url' => $urls['success'],
            'fail_url' => $urls['fail'],
            'cancel_url' => $urls['cancel'],
            'ipn_url' => $urls['ipn'],
            'cus_name' => $customer['name'],
            'cus_email' => $customer['email'],
            'cus_phone' => $customer['phone'],
            'cus_add1' => $customer['address'],
            'cus_city' => 'Dhaka',
            'cus_country' => 'Bangladesh',
            'shipping_method' => 'NO',
            'num_of_item' => 1,
            'product_name' => $customer['product'],
            'product_category' => 'Education',
            'product_profile' => 'non-physical-goods',
        ]);

        $url = $res->json('GatewayPageURL');

        if (strtoupper((string) $res->json('status')) !== 'SUCCESS' || ! $url) {
            throw new GatewayException($res->json('failedreason') ?: 'SSLCommerz did not start the payment.');
        }

        return $url;
    }

    public function verify(OnlinePayment $payment, Request $request): VerifyResult
    {
        $valId = (string) $request->input('val_id');

        if ($valId === '') {
            return new VerifyResult(false, raw: $request->all(), message: 'Payment was not completed.');
        }

        $res = Http::timeout(30)->get($this->base().'/validator/api/validationserverAPI.php', [
            'val_id' => $valId,
            'store_id' => $this->config['store_id'],
            'store_passwd' => $this->config['store_password'],
            'format' => 'json',
        ]);

        $data = $res->json() ?? [];
        $ok = in_array($data['status'] ?? '', ['VALID', 'VALIDATED'], true)
            && ($data['tran_id'] ?? null) === $payment->tran_id;

        return new VerifyResult(
            $ok,
            isset($data['currency_amount']) ? (float) $data['currency_amount'] : (isset($data['amount']) ? (float) $data['amount'] : null),
            $data['bank_tran_id'] ?? null,
            $data,
            $ok ? null : 'SSLCommerz could not validate the payment.',
        );
    }
}
