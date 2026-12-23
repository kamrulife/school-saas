<?php

namespace App\Services;

use App\Services\Payments\Gateway;
use App\Services\Payments\GatewayException;
use App\Services\Payments\PaymentGateways;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/** SaaS package checkout gateways. Credentials live in platform settings, not a school. */
class PlatformGateways
{
    private const KEY = 'saas_payment_gateways';

    /** @return array<string, array<string, string|null>> */
    public function all(): array
    {
        $stored = SettingPlatform::get(self::KEY);
        $config = [];

        if (is_string($stored) && $stored !== '') {
            try {
                $config = json_decode(Crypt::decryptString($stored), true) ?: [];
            } catch (DecryptException) {
                $config = [];
            }
        }

        return $this->withLegacySsl($config);
    }

    /** @param array<string, array<string, string|null>> $config */
    public function save(array $config): void
    {
        SettingPlatform::set([
            self::KEY => Crypt::encryptString(json_encode($config)),
        ]);

        $ssl = $config['sslcommerz'] ?? [];
        SettingPlatform::set([
            'sslcommerz_store_id' => (string) ($ssl['store_id'] ?? ''),
            'sslcommerz_store_password' => (string) ($ssl['store_password'] ?? ''),
            'sslcommerz_sandbox' => ($ssl['sandbox'] ?? '1') === '1' ? '1' : '0',
        ]);
    }

    /** @return array<string, string|null> */
    public function config(string $gateway): array
    {
        return $this->all()[$gateway] ?? [];
    }

    public function isReady(string $gateway): bool
    {
        $config = $this->config($gateway);

        if (! isset(PaymentGateways::GATEWAYS[$gateway]) || ($config['enabled'] ?? '0') !== '1') {
            return false;
        }

        foreach (array_keys(PaymentGateways::GATEWAYS[$gateway]['fields']) as $field) {
            if (blank($config[$field] ?? null)) {
                return false;
            }
        }

        return true;
    }

    /** @return list<array{key: string, label: string}> */
    public function enabled(): array
    {
        return collect(PaymentGateways::GATEWAYS)
            ->filter(fn ($def, $key) => $this->isReady($key))
            ->map(fn ($def, $key) => ['key' => $key, 'label' => $def['label']])
            ->values()
            ->all();
    }

    public function driver(string $gateway): Gateway
    {
        $class = PaymentGateways::GATEWAYS[$gateway]['driver'] ?? null;

        if (! $class || ! $this->isReady($gateway)) {
            throw new GatewayException('This payment method is not available.');
        }

        return new $class($this->config($gateway));
    }

    /** @return list<array<string, mixed>> */
    public function form(): array
    {
        $all = $this->all();

        return collect(PaymentGateways::GATEWAYS)->map(function (array $def, string $key) use ($all) {
            $config = $all[$key] ?? [];

            return [
                'key' => $key,
                'label' => $def['label'],
                'enabled' => ($config['enabled'] ?? '0') === '1',
                'sandbox' => ($config['sandbox'] ?? '1') !== '0',
                'ready' => $this->isReady($key),
                'fields' => collect($def['fields'])->map(fn (array $field, string $name) => [
                    'name' => $name,
                    'label' => $field['label'],
                    'secret' => (bool) ($field['secret'] ?? false),
                    'multiline' => (bool) ($field['multiline'] ?? false),
                    'value' => ($field['secret'] ?? false) ? '' : (string) ($config[$name] ?? ''),
                    'saved' => filled($config[$name] ?? null),
                ])->values(),
            ];
        })->values()->all();
    }

    /** @param array<string, array<string, string|null>> $config */
    private function withLegacySsl(array $config): array
    {
        if (filled($config['sslcommerz']['store_id'] ?? null)) {
            return $config;
        }

        $store = (string) SettingPlatform::get('sslcommerz_store_id', '');
        if ($store === '') {
            return $config;
        }

        $config['sslcommerz'] = [
            'enabled' => '1',
            'sandbox' => (string) SettingPlatform::get('sslcommerz_sandbox', '1'),
            'store_id' => $store,
            'store_password' => (string) SettingPlatform::get('sslcommerz_store_password', ''),
        ];

        return $config;
    }
}
