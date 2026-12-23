<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SslCommerzService
{
    public function isConfigured(): bool
    {
        return $this->storeId() !== '' && $this->storePassword() !== '';
    }

    public function storeId(): string
    {
        return trim((string) (SettingPlatform::get('sslcommerz_store_id') ?: config('saas.sslcommerz.store_id')));
    }

    public function storePassword(): string
    {
        return trim((string) (SettingPlatform::get('sslcommerz_store_password') ?: config('saas.sslcommerz.store_password')));
    }

    public function isSandbox(): bool
    {
        $v = SettingPlatform::get('sslcommerz_sandbox');
        if ($v === null || $v === '') {
            return (bool) config('saas.sslcommerz.sandbox', true);
        }

        return $v === '1' || $v === 'true';
    }

    public function baseUrl(): string
    {
        return $this->isSandbox()
            ? 'https://sandbox.sslcommerz.com'
            : 'https://securepay.sslcommerz.com';
    }

    /**
     * @param  array<string, mixed>  $customer
     * @return array{success:bool,gateway_url?:string,sessionkey?:string,message?:string}
     */
    public function initiate(string $tranId, float $amount, array $customer, string $successUrl, string $failUrl, string $cancelUrl, string $ipnUrl): array
    {
        if (! $this->isConfigured()) {
            return ['success' => false, 'message' => 'SSLCommerz is not configured.'];
        }

        try {
            $response = Http::asForm()->timeout(20)->post($this->baseUrl().'/gwprocess/v4/api.php', [
                'store_id' => $this->storeId(),
                'store_passwd' => $this->storePassword(),
                'total_amount' => number_format($amount, 2, '.', ''),
                'currency' => 'BDT',
                'tran_id' => $tranId,
                'success_url' => $successUrl,
                'fail_url' => $failUrl,
                'cancel_url' => $cancelUrl,
                'ipn_url' => $ipnUrl,
                'cus_name' => $customer['name'] ?? 'Customer',
                'cus_email' => $customer['email'] ?? 'noreply@example.com',
                'cus_phone' => $customer['phone'] ?? '01700000000',
                'cus_add1' => $customer['address'] ?? 'Dhaka',
                'cus_city' => 'Dhaka',
                'cus_country' => 'Bangladesh',
                'shipping_method' => 'NO',
                'product_name' => $customer['product'] ?? 'School Package',
                'product_category' => 'SaaS',
                'product_profile' => 'non-physical-goods',
            ]);

            $body = $response->json() ?? [];
            if (($body['status'] ?? '') === 'SUCCESS' && ! empty($body['GatewayPageURL'])) {
                return [
                    'success' => true,
                    'gateway_url' => $body['GatewayPageURL'],
                    'sessionkey' => $body['sessionkey'] ?? null,
                ];
            }

            return [
                'success' => false,
                'message' => $body['failedreason'] ?? 'Could not start payment session.',
            ];
        } catch (\Throwable $e) {
            Log::warning('[SSLCommerz] initiate failed: '.$e->getMessage());

            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /** @return array{valid:bool,tran_id?:string,amount?:string,status?:string} */
    public function validate(string $valId, float $amount, string $currency = 'BDT'): array
    {
        try {
            $response = Http::timeout(20)->get($this->baseUrl().'/validator/api/validationserverAPI.php', [
                'val_id' => $valId,
                'store_id' => $this->storeId(),
                'store_passwd' => $this->storePassword(),
                'format' => 'json',
            ]);

            $body = $response->json() ?? [];
            $status = strtoupper((string) ($body['status'] ?? ''));
            $ok = in_array($status, ['VALID', 'VALIDATED'], true);
            $paid = (float) ($body['amount'] ?? 0);

            if ($ok && abs($paid - $amount) > 1) {
                $ok = false;
            }

            return [
                'valid' => $ok,
                'tran_id' => $body['tran_id'] ?? null,
                'amount' => $body['amount'] ?? null,
                'status' => $status,
            ];
        } catch (\Throwable $e) {
            Log::warning('[SSLCommerz] validate failed: '.$e->getMessage());

            return ['valid' => false];
        }
    }
}
