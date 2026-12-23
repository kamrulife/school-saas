<?php

namespace App\Services;

use App\Models\SmsLog;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * School SMS outbox via Surokkhait (https://surokkhait.com/api/smsapi).
 */
class SmsService
{
    public const GATEWAYS = ['none', 'surokkhait'];

    private const SUROKKHAIT_URL = 'https://surokkhait.com/api/smsapi';

    public function __construct(private readonly SiteSettings $settings) {}

    public function send(string $recipient, string $message, string $type = 'manual', ?int $studentId = null, ?int $userId = null): SmsLog
    {
        $phone = preg_replace('/[^\d+]/', '', $recipient) ?: $recipient;

        [$status, $response] = $this->gateway() === 'surokkhait' && $this->isConfigured()
            ? $this->sendViaSurokkhait($phone, $message)
            : ['logged', 'No SMS gateway is configured. The message was saved in the outbox.'];

        return SmsLog::create([
            'recipient' => $phone,
            'student_id' => $studentId,
            'message' => $message,
            'type' => $type,
            'status' => $status,
            'response' => $response,
            'user_id' => $userId,
        ]);
    }

    public function gateway(): string
    {
        $gateway = (string) ($this->settings->get('sms_gateway') ?: 'none');

        // Migrate old BulkSMSBD / device flags to Surokkhait.
        if (in_array($gateway, ['bulksmsbd', 'device'], true)) {
            return 'surokkhait';
        }

        return in_array($gateway, self::GATEWAYS, true) ? $gateway : 'none';
    }

    public function apiKey(): ?string
    {
        return $this->decrypt('sms_api_key');
    }

    public function isConfigured(): bool
    {
        return $this->gateway() === 'surokkhait' && filled($this->apiKey());
    }

    /** Local BD mobile: 01XXXXXXXXX (Surokkhait example format). */
    public static function normalizeBdNumber(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);

        return match (true) {
            str_starts_with($digits, '8801') && strlen($digits) >= 13 => '0'.substr($digits, 3),
            str_starts_with($digits, '01') => $digits,
            str_starts_with($digits, '1') && strlen($digits) === 10 => '0'.$digits,
            default => $digits,
        };
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function sendViaSurokkhait(string $phone, string $message): array
    {
        $payload = [
            'api_key' => $this->apiKey(),
            'type' => 'text',
            'number' => self::normalizeBdNumber($phone),
            'message' => $message,
        ];

        try {
            // Docs support GET and POST; POST form is preferred.
            $res = Http::timeout(20)->asForm()->post(self::SUROKKHAIT_URL, $payload);
        } catch (Throwable $e) {
            return ['failed', 'Could not reach Surokkhait: '.$e->getMessage()];
        }

        $body = trim((string) $res->body());
        $json = $res->json();

        if ($res->successful() && $this->looksSuccessful($json, $body)) {
            $ok = is_array($json)
                ? ($json['success_message'] ?? $json['message'] ?? $json['status'] ?? $body)
                : $body;

            return ['sent', mb_substr((string) $ok, 0, 240) ?: 'SMS submitted successfully'];
        }

        $reason = is_array($json)
            ? ($json['error_message'] ?? $json['message'] ?? $json['error'] ?? null)
            : null;

        return ['failed', $reason ?: ('HTTP '.$res->status().': '.mb_substr($body, 0, 200))];
    }

    private function looksSuccessful(mixed $json, string $body): bool
    {
        if (is_array($json)) {
            $code = $json['response_code'] ?? $json['code'] ?? $json['status_code'] ?? null;
            if (in_array((int) $code, [200, 202], true)) {
                return true;
            }
            $status = strtolower((string) ($json['status'] ?? ''));
            if (in_array($status, ['success', 'ok', 'sent', 'true', '1'], true)) {
                return true;
            }
            if (($json['success'] ?? null) === true || ($json['success'] ?? null) === 1) {
                return true;
            }
            if (isset($json['error']) || isset($json['error_message'])) {
                return false;
            }
        }

        $lower = strtolower($body);

        if ($lower === '' || str_contains($lower, 'error') || str_contains($lower, 'fail') || str_contains($lower, 'invalid')) {
            return false;
        }

        return str_contains($lower, 'success')
            || str_contains($lower, 'ok')
            || str_contains($lower, 'sent')
            || is_numeric($body);
    }

    public function balance(): ?string
    {
        return null;
    }

    private function decrypt(string $key): ?string
    {
        $stored = $this->settings->get($key);
        if (! $stored) {
            return null;
        }

        try {
            return Crypt::decryptString($stored);
        } catch (DecryptException) {
            return null;
        }
    }
}
