<?php

namespace App\Services\Payments;

use App\Models\OnlinePayment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** Nagad merchant checkout (API v-0.2.0, RSA encrypted + signed payloads). */
class NagadGateway extends Gateway
{
    private function base(): string
    {
        return $this->sandbox()
            ? 'http://sandbox.mynagad.com:10080/remote-payment-gateway-1.0/api/dfs'
            : 'https://api.mynagad.com/api/dfs';
    }

    public function initiate(OnlinePayment $payment, array $urls, array $customer): string
    {
        $merchantId = $this->config['merchant_id'];
        $dateTime = now('Asia/Dhaka')->format('YmdHis');
        $sensitive = [
            'merchantId' => $merchantId,
            'datetime' => $dateTime,
            'orderId' => $payment->tran_id,
            'challenge' => Str::random(40),
        ];

        try {
            $init = $this->client()->post($this->base()."/check-out/initialize/{$merchantId}/{$payment->tran_id}", [
                'accountNumber' => $this->config['merchant_number'],
                'dateTime' => $dateTime,
                'sensitiveData' => $this->encrypt($sensitive),
                'signature' => $this->sign($sensitive),
            ])->json() ?? [];
        } catch (ConnectionException) {
            throw new GatewayException('Nagad server is not reachable. Nagad only accepts requests from IP addresses they have whitelisted for this merchant.');
        }

        if (empty($init['sensitiveData'])) {
            throw new GatewayException('Nagad: '.($init['message'] ?? 'could not start the payment.'));
        }

        $plain = json_decode($this->decrypt($init['sensitiveData']), true) ?: [];

        if (empty($plain['paymentReferenceId'])) {
            throw new GatewayException('Nagad: invalid response. Check the merchant private key.');
        }

        $order = [
            'merchantId' => $merchantId,
            'orderId' => $payment->tran_id,
            'currencyCode' => '050',
            'amount' => $this->amount($payment),
            'challenge' => $plain['challenge'],
        ];

        $complete = $this->client()->post($this->base().'/check-out/complete/'.$plain['paymentReferenceId'], [
            'sensitiveData' => $this->encrypt($order),
            'signature' => $this->sign($order),
            'merchantCallbackURL' => $urls['success'],
            'additionalMerchantInfo' => ['invoice' => $customer['product']],
        ])->json() ?? [];

        if (($complete['status'] ?? null) !== 'Success' || empty($complete['callBackUrl'])) {
            throw new GatewayException('Nagad: '.($complete['message'] ?? 'could not start the payment.'));
        }

        $payment->update(['gateway_ref' => $plain['paymentReferenceId']]);

        return $complete['callBackUrl'];
    }

    public function verify(OnlinePayment $payment, Request $request): VerifyResult
    {
        $ref = (string) ($request->query('payment_ref_id') ?: $payment->gateway_ref);

        if ($ref === '') {
            return new VerifyResult(false, raw: $request->query(), message: 'Nagad payment was not completed.');
        }

        $data = Http::timeout(30)->acceptJson()->get($this->base().'/verify/payment/'.$ref)->json() ?? [];
        $ok = ($data['status'] ?? null) === 'Success' && (string) ($data['orderId'] ?? '') === $payment->tran_id;

        return new VerifyResult(
            $ok,
            isset($data['amount']) ? (float) $data['amount'] : null,
            $data['issuerPaymentRefNo'] ?? ($data['paymentRefId'] ?? null),
            $data,
            $ok ? null : 'Nagad: '.($data['message'] ?? $data['status'] ?? 'payment not completed.'),
        );
    }

    private function client(): \Illuminate\Http\Client\PendingRequest
    {
        return Http::connectTimeout(8)->timeout(30)->acceptJson()->asJson()->withHeaders([
            'X-KM-Api-Version' => 'v-0.2.0',
            'X-KM-IP-V4' => request()->ip() ?? '127.0.0.1',
            'X-KM-Client-Type' => 'PC_WEB',
        ]);
    }

    private function encrypt(array $data): string
    {
        $key = openssl_pkey_get_public(self::pem($this->config['public_key'], 'PUBLIC KEY'));
        if (! $key || ! openssl_public_encrypt(json_encode($data), $out, $key)) {
            throw new GatewayException('Nagad public key is not valid.');
        }

        return base64_encode($out);
    }

    /** @return \OpenSSLAsymmetricKey|false */
    private function privateKey(): mixed
    {
        return openssl_pkey_get_private(self::pem($this->config['private_key'], 'PRIVATE KEY'))
            ?: openssl_pkey_get_private(self::pem($this->config['private_key'], 'RSA PRIVATE KEY'));
    }

    private function decrypt(string $data): string
    {
        $key = $this->privateKey();
        if (! $key || ! openssl_private_decrypt(base64_decode($data), $out, $key)) {
            throw new GatewayException('Nagad merchant private key is not valid.');
        }

        return $out;
    }

    private function sign(array $data): string
    {
        $key = $this->privateKey();
        if (! $key || ! openssl_sign(json_encode($data), $signature, $key, OPENSSL_ALGO_SHA256)) {
            throw new GatewayException('Nagad merchant private key is not valid.');
        }

        return base64_encode($signature);
    }

    /** Nagad hands out bare base64 keys; wrap them in PEM headers when needed. */
    private static function pem(?string $key, string $label): string
    {
        $key = trim((string) $key);

        if (str_contains($key, '-----BEGIN')) {
            return $key;
        }

        return "-----BEGIN {$label}-----\n".chunk_split(preg_replace('/\s+/', '', $key), 64, "\n")."-----END {$label}-----";
    }
}
