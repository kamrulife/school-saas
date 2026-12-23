<?php

namespace App\Services\Payments;

use App\Models\OnlinePayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/** EPS — Easy Payment System (eps.com.bd) merchant API v1. */
class EpsGateway extends Gateway
{
    private function base(): string
    {
        return $this->sandbox() ? 'https://sandboxpgapi.eps.com.bd/v1' : 'https://pgapi.eps.com.bd/v1';
    }

    /** EPS signs every call with base64(HMAC-SHA512(value, hash key)) in the x-hash header. */
    private function hash(string $value): string
    {
        return base64_encode(hash_hmac('sha512', $value, $this->config['hash_key'], true));
    }

    private function token(): string
    {
        $res = Http::timeout(30)->acceptJson()->asJson()
            ->withHeaders(['x-hash' => $this->hash($this->config['username'])])
            ->post($this->base().'/Auth/GetToken', [
                'userName' => $this->config['username'],
                'password' => $this->config['password'],
            ]);

        $token = $res->json('token');

        if (! $token) {
            throw new GatewayException('EPS login failed: '.($res->json('errorMessage') ?: 'check the EPS credentials'));
        }

        return $token;
    }

    public function initiate(OnlinePayment $payment, array $urls, array $customer): string
    {
        $res = Http::timeout(30)->acceptJson()->asJson()
            ->withToken($this->token())
            ->withHeaders(['x-hash' => $this->hash($payment->tran_id)])
            ->post($this->base().'/EPSEngine/InitializeEPS', [
                'merchantId' => $this->config['merchant_id'],
                'storeId' => $this->config['store_id'],
                'CustomerOrderId' => $payment->tran_id,
                'merchantTransactionId' => $payment->tran_id,
                'transactionTypeId' => 1,
                'financialEntityId' => 0,
                'transitionStatusId' => 0,
                'totalAmount' => (float) $this->amount($payment),
                'ipAddress' => request()->ip() ?? '127.0.0.1',
                'version' => '1',
                'successUrl' => $urls['success'],
                'failUrl' => $urls['fail'],
                'cancelUrl' => $urls['cancel'],
                'customerName' => $customer['name'],
                'customerEmail' => $customer['email'],
                'CustomerAddress' => $customer['address'],
                'CustomerCity' => 'Dhaka',
                'CustomerState' => 'Dhaka',
                'CustomerPostcode' => '1000',
                'CustomerCountry' => 'BD',
                'CustomerPhone' => $customer['phone'],
                'ProductName' => $customer['product'],
                'ProductProfile' => 'general',
                'ProductCategory' => 'Education',
                'NoOfItem' => '1',
            ]);

        $url = $res->json('RedirectURL');

        if (! $url) {
            throw new GatewayException('EPS: '.($res->json('ErrorMessage') ?: 'could not start the payment.'));
        }

        $payment->update(['gateway_ref' => $res->json('TransactionId')]);

        return $url;
    }

    public function verify(OnlinePayment $payment, Request $request): VerifyResult
    {
        $data = Http::timeout(30)->acceptJson()
            ->withToken($this->token())
            ->withHeaders(['x-hash' => $this->hash($payment->tran_id)])
            ->get($this->base().'/EPSEngine/CheckMerchantTransactionStatus', ['merchantTransactionId' => $payment->tran_id])
            ->json() ?? [];

        $ok = strcasecmp((string) ($data['Status'] ?? ''), 'Success') === 0
            && (string) ($data['MerchantTransactionId'] ?? $payment->tran_id) === $payment->tran_id;

        return new VerifyResult(
            $ok,
            isset($data['TotalAmount']) ? (float) $data['TotalAmount'] : null,
            $data['EpsTransactionId'] ?? ($data['FinancialEntity'] ?? null),
            $data,
            $ok ? null : 'EPS: '.($data['ErrorMessage'] ?? $data['Status'] ?? 'payment not completed.'),
        );
    }
}
