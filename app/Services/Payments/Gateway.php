<?php

namespace App\Services\Payments;

use App\Models\OnlinePayment;
use Illuminate\Http\Request;

abstract class Gateway
{
    /** @param array<string, string|null> $config credentials + 'sandbox' flag */
    public function __construct(protected readonly array $config) {}

    /**
     * Start a checkout and return the URL the payer is sent to.
     *
     * @param  array{success: string, fail: string, cancel: string, ipn: string}  $urls
     * @param  array{name: string, email: string, phone: string, address: string, product: string}  $customer
     *
     * @throws GatewayException
     */
    abstract public function initiate(OnlinePayment $payment, array $urls, array $customer): string;

    /**
     * Ask the gateway (server to server) whether the payment really succeeded.
     * Never trust the browser redirect alone.
     *
     * @throws GatewayException
     */
    abstract public function verify(OnlinePayment $payment, Request $request): VerifyResult;

    protected function sandbox(): bool
    {
        return ($this->config['sandbox'] ?? '1') === '1';
    }

    protected function amount(OnlinePayment $payment): string
    {
        return number_format($payment->amount, 2, '.', '');
    }
}
