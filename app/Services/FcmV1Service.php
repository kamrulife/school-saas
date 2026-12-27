<?php

namespace App\Services;

use App\Models\FcmToken;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmV1Service
{
    /**
     * Dispatch a high-priority data-only FCM v1 message for an attendance call
     * to all active tokens belonging to the student within the tenant school.
     */
    public function sendAttendanceCall(int $schoolId, int $studentId, string $callerTitle, array $extra = []): int
    {
        $tokens = FcmToken::query()
            ->active()
            ->where('school_id', $schoolId)
            ->where('student_id', $studentId)
            ->pluck('token')
            ->all();

        if (empty($tokens)) {
            Log::info('FCM v1 skipped: no active tokens for student', [
                'school_id' => $schoolId,
                'student_id' => $studentId,
            ]);
            return 0;
        }

        $accessToken = $this->getAccessToken();
        $projectId = (string) (config('services.fcm.project_id') ?: env('FIREBASE_PROJECT_ID', ''));

        if ($accessToken === '' || $projectId === '') {
            Log::warning('FCM v1 skipped: missing Firebase credentials or project ID.', [
                'school_id' => $schoolId,
                'student_id' => $studentId,
            ]);
            return 0;
        }

        $dataPayload = array_merge([
            'type' => 'attendance_call',
            'student_id' => (string) $studentId,
            'school_id' => (string) $schoolId,
            'caller_title' => $callerTitle,
            'timestamp' => (string) now()->timestamp,
        ], array_map('strval', $extra));

        $endpoint = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";
        $sent = 0;

        foreach ($tokens as $token) {
            $response = Http::withToken($accessToken)
                ->timeout(8)
                ->post($endpoint, [
                    'message' => [
                        'token' => $token,
                        'data' => $dataPayload,
                        'android' => [
                            'priority' => 'HIGH',
                            'ttl' => '60s',
                        ],
                    ],
                ]);

            if ($response->successful()) {
                $sent++;
                FcmToken::where('token', $token)->update(['last_used_at' => now()]);
                Log::info('FCM v1 sent', [
                    'school_id' => $schoolId,
                    'student_id' => $studentId,
                    'token' => $this->maskToken($token),
                    'status' => $response->status(),
                ]);
            } else {
                $body = $response->json();
                $errorCode = $body['error']['details'][0]['errorCode'] ?? ($body['error']['status'] ?? '');
                if (in_array($errorCode, ['UNREGISTERED', 'INVALID_ARGUMENT', 'NOT_FOUND'], true)) {
                    FcmToken::where('token', $token)->update(['revoked_at' => now()]);
                }
                Log::warning('FCM v1 send failed', [
                    'school_id' => $schoolId,
                    'student_id' => $studentId,
                    'token' => $this->maskToken($token),
                    'status' => $response->status(),
                    'error' => $errorCode,
                ]);
            }
        }

        return $sent;
    }

    private function getAccessToken(): string
    {
        return Cache::remember('fcm_v1_oauth_token', now()->addMinutes(50), function () {
            $credPath = (string) (config('services.fcm.credentials') ?: env('FIREBASE_CREDENTIALS_PATH', storage_path('app/firebase-service-account.json')));
            if (! is_file($credPath)) {
                return '';
            }

            $json = json_decode((string) file_get_contents($credPath), true);
            if (! is_array($json) || empty($json['client_email']) || empty($json['private_key'])) {
                return '';
            }

            $now = time();
            $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claim = $this->base64UrlEncode(json_encode([
                'iss' => $json['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ]));

            $signature = '';
            openssl_sign("{$header}.{$claim}", $signature, $json['private_key'], OPENSSL_ALGO_SHA256);
            $jwt = "{$header}.{$claim}.".$this->base64UrlEncode($signature);

            $res = Http::asForm()->timeout(8)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            return (string) ($res->json('access_token') ?? '');
        });
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function maskToken(string $token): string
    {
        $len = strlen($token);
        if ($len <= 16) {
            return substr($token, 0, 4).'...';
        }
        return substr($token, 0, 10).'...'.substr($token, -6);
    }
}
