<?php

namespace App\Services;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Zoom Server-to-Server OAuth (account credentials) for creating live class meetings.
 *
 * @see https://developers.zoom.us/docs/internal-apps/s2s-oauth/
 */
class ZoomService
{
    private const TOKEN_URL = 'https://zoom.us/oauth/token';

    private const API_BASE = 'https://api.zoom.us/v2';

    private const CACHE_KEY = 'zoom.access_token';

    public function __construct(private readonly SiteSettings $settings) {}

    public function isConfigured(): bool
    {
        return filled($this->accountId())
            && filled($this->clientId())
            && filled($this->clientSecret());
    }

    public function accountId(): ?string
    {
        $v = trim((string) ($this->settings->get('zoom_account_id') ?? ''));

        return $v !== '' ? $v : null;
    }

    public function clientId(): ?string
    {
        return $this->decrypt('zoom_client_id');
    }

    public function clientSecret(): ?string
    {
        return $this->decrypt('zoom_client_secret');
    }

    public function timezone(): string
    {
        $tz = trim((string) ($this->settings->get('zoom_timezone') ?: config('app.timezone') ?: 'Asia/Dhaka'));

        return $tz !== '' ? $tz : 'Asia/Dhaka';
    }

    /**
     * Create a scheduled Zoom meeting.
     *
     * @param  array{topic: string, start_time: string, duration: int, password?: string|null, agenda?: string|null}  $payload
     * @return array{id: string, join_url: string, start_url: string, password: string|null}
     */
    public function createMeeting(array $payload): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Zoom API is not configured. Add Account ID, Client ID and Client Secret first.');
        }

        $body = [
            'topic' => $payload['topic'],
            'type' => 2,
            'start_time' => $payload['start_time'],
            'duration' => max(1, (int) $payload['duration']),
            'timezone' => $this->timezone(),
            'agenda' => $payload['agenda'] ?? '',
            'settings' => [
                'host_video' => true,
                'participant_video' => true,
                'join_before_host' => true,
                'mute_upon_entry' => true,
                'waiting_room' => false,
                'approval_type' => 2,
            ],
        ];

        if (! empty($payload['password'])) {
            $body['password'] = $payload['password'];
        }

        $res = Http::withToken($this->accessToken())
            ->acceptJson()
            ->asJson()
            ->timeout(30)
            ->post(self::API_BASE.'/users/me/meetings', $body);

        if (! $res->successful()) {
            throw new RuntimeException($this->errorMessage($res->json(), $res->body(), $res->status()));
        }

        $data = $res->json();

        return [
            'id' => (string) ($data['id'] ?? ''),
            'join_url' => (string) ($data['join_url'] ?? ''),
            'start_url' => (string) ($data['start_url'] ?? ''),
            'password' => isset($data['password']) ? (string) $data['password'] : null,
        ];
    }

    public function deleteMeeting(?string $meetingId): void
    {
        if (! $meetingId || ! $this->isConfigured()) {
            return;
        }

        try {
            Http::withToken($this->accessToken())
                ->acceptJson()
                ->timeout(20)
                ->delete(self::API_BASE.'/meetings/'.$meetingId);
        } catch (Throwable) {
            // Best-effort cleanup; local record still deletes.
        }
    }

    /** @return array{ok: bool, message: string} */
    public function testConnection(): array
    {
        try {
            $token = $this->accessToken(force: true);
            $res = Http::withToken($token)
                ->acceptJson()
                ->timeout(20)
                ->get(self::API_BASE.'/users/me');

            if (! $res->successful()) {
                return ['ok' => false, 'message' => $this->errorMessage($res->json(), $res->body(), $res->status())];
            }

            $email = $res->json('email') ?: $res->json('id') ?: 'Zoom user';

            return ['ok' => true, 'message' => 'Connected as '.$email];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function clearTokenCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private function accessToken(bool $force = false): string
    {
        if (! $force) {
            $cached = Cache::get(self::CACHE_KEY);
            if (is_string($cached) && $cached !== '') {
                return $cached;
            }
        }

        $accountId = $this->accountId();
        $clientId = $this->clientId();
        $clientSecret = $this->clientSecret();

        if (! $accountId || ! $clientId || ! $clientSecret) {
            throw new RuntimeException('Zoom API credentials are incomplete.');
        }

        $res = Http::asForm()
            ->withBasicAuth($clientId, $clientSecret)
            ->timeout(20)
            ->post(self::TOKEN_URL, [
                'grant_type' => 'account_credentials',
                'account_id' => $accountId,
            ]);

        if (! $res->successful()) {
            throw new RuntimeException($this->errorMessage($res->json(), $res->body(), $res->status()));
        }

        $token = (string) ($res->json('access_token') ?? '');
        if ($token === '') {
            throw new RuntimeException('Zoom did not return an access token.');
        }

        $ttl = max(60, ((int) ($res->json('expires_in') ?? 3600)) - 120);
        Cache::put(self::CACHE_KEY, $token, $ttl);

        return $token;
    }

    private function errorMessage(mixed $json, string $body, int $status): string
    {
        if (is_array($json)) {
            $msg = $json['message'] ?? $json['reason'] ?? $json['error_description'] ?? $json['error'] ?? null;
            if (is_string($msg) && $msg !== '') {
                return $msg;
            }
        }

        $snippet = mb_substr(trim($body), 0, 180);

        return $snippet !== '' ? $snippet : 'Zoom API error (HTTP '.$status.')';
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
            return is_string($stored) && $stored !== '' ? $stored : null;
        }
    }
}
