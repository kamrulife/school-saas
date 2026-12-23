<?php

namespace App\Services;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Platform SMS for SaaS orders, via Surokkhait. */
class PlatformSms
{
    private const URL = 'https://surokkhait.com/api/smsapi';

    public function enabled(): bool
    {
        return SettingPlatform::get('saas_sms_enabled', '0') === '1' && filled($this->apiKey());
    }

    public function apiKey(): ?string
    {
        $stored = SettingPlatform::get('saas_sms_api_key');
        if (! is_string($stored) || $stored === '') {
            return null;
        }

        try {
            return Crypt::decryptString($stored);
        } catch (DecryptException) {
            return null;
        }
    }

    public function hasKey(): bool
    {
        return filled($this->apiKey());
    }

    /** @return array{0: string, 1: string} status, message */
    public function send(?string $phone, string $message): array
    {
        if (! $this->enabled() || blank($phone)) {
            return ['skipped', 'SMS gateway is off or the phone number is empty.'];
        }

        try {
            $res = Http::timeout(20)->asForm()->post(self::URL, [
                'api_key' => $this->apiKey(),
                'type' => 'text',
                'number' => SmsService::normalizeBdNumber($phone),
                'message' => $message,
            ]);
        } catch (Throwable $e) {
            return ['failed', 'Could not reach Surokkhait: '.$e->getMessage()];
        }

        $body = trim((string) $res->body());
        if ($res->successful()) {
            return ['sent', mb_substr($body, 0, 240) ?: 'SMS submitted'];
        }

        return ['failed', 'HTTP '.$res->status().': '.mb_substr($body, 0, 200)];
    }
}
