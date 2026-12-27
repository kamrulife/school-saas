<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\FcmToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FcmTokenController extends Controller
{
    /**
     * Register or refresh the authenticated student's device FCM token.
     */
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:512'],
            'platform' => ['nullable', 'string', 'max:32'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ]);

        $user = $request->user();
        $schoolId = (int) ($user->school_id ?? 0);
        $studentId = (int) ($user->student_id ?? $user->id);

        if ($schoolId <= 0) {
            return response()->json(['message' => 'Missing tenant school_id'], 422);
        }

        // Deactivate older stale tokens for this student on the same platform
        FcmToken::query()
            ->active()
            ->where('school_id', $schoolId)
            ->where('student_id', $studentId)
            ->where('platform', $data['platform'] ?? 'android')
            ->where('token', '!=', $data['token'])
            ->update(['revoked_at' => now()]);

        $record = FcmToken::updateOrCreate(
            ['token' => $data['token']],
            [
                'school_id' => $schoolId,
                'branch_id' => $user->branch_id ?? null,
                'user_id' => $user->id,
                'student_id' => $studentId,
                'platform' => $data['platform'] ?? 'android',
                'device_name' => $data['device_name'] ?? null,
                'last_used_at' => now(),
                'revoked_at' => null,
            ]
        );

        return response()->json([
            'ok' => true,
            'id' => $record->id,
            'school_id' => $record->school_id,
            'student_id' => $record->student_id,
        ]);
    }

    /**
     * Revoke a device FCM token on logout.
     */
    public function revoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['nullable', 'string', 'max:512'],
        ]);

        $user = $request->user();
        $query = FcmToken::query()->where('user_id', $user->id);

        if (! empty($data['token'])) {
            $query->where('token', $data['token']);
        }

        $updated = $query->update(['revoked_at' => now()]);

        return response()->json([
            'ok' => true,
            'revoked' => $updated,
        ]);
    }

    /**
     * Log student's native lock-screen call action (accept / decline).
     */
    public function logCallAction(Request $request): JsonResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:accept,decline'],
            'student_id' => ['nullable', 'integer'],
            'school_id' => ['nullable', 'integer'],
            'timestamp' => ['nullable', 'string', 'max:64'],
        ]);

        $user = $request->user();
        Activity::record(
            $user?->id,
            'attendance.call.'.$data['action'],
            sprintf(
                'Student %s attendance call (%s)',
                $data['student_id'] ?? $user?->student_id ?? 'unknown',
                $data['action']
            )
        );

        return response()->json(['ok' => true]);
    }
}
