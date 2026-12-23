<?php

namespace App\Services;

use App\Models\Student;
use Carbon\Carbon;

class AttendanceNotifier
{
    public function __construct(
        private readonly SmsService $sms,
        private readonly SiteSettings $settings,
    ) {}

    public function lateAfter(): string
    {
        $value = trim((string) ($this->settings->get('attendance_late_after') ?: '09:00'));

        return preg_match('/^\d{2}:\d{2}$/', $value) ? $value : '09:00';
    }

    public function isLate(Carbon $clockIn): bool
    {
        return $clockIn->format('H:i') > $this->lateAfter();
    }

    public function notifyClockIn(Student $student, Carbon $time, bool $late = false): void
    {
        if (! $this->enabled('attendance_sms_clock_in')) {
            return;
        }

        $phone = $student->guardianPhone();
        if (! $phone) {
            return;
        }

        $clock = $time->format('h:i A');
        $message = $late
            ? "{$student->name} আজ {$clock}-এ দেরিতে স্কুলে এসেছে।"
            : "{$student->name} আজ {$clock}-এ স্কুলে প্রবেশ করেছে (Clock In)।";

        $this->sms->send($phone, $message, $late ? 'late' : 'attendance', $student->id);
    }

    public function notifyClockOut(Student $student, Carbon $time): void
    {
        if (! $this->enabled('attendance_sms_clock_out')) {
            return;
        }

        $phone = $student->guardianPhone();
        if (! $phone) {
            return;
        }

        $clock = $time->format('h:i A');
        $this->sms->send(
            $phone,
            "{$student->name} আজ {$clock}-এ স্কুল থেকে বের হয়েছে (Clock Out)।",
            'attendance',
            $student->id,
        );
    }

    public function notifyAbsent(Student $student, string $date): void
    {
        if (! $this->enabled('attendance_sms_absent')) {
            return;
        }

        $phone = $student->guardianPhone();
        if (! $phone) {
            return;
        }

        $this->sms->send(
            $phone,
            "{$student->name} আজ ({$date}) স্কুলে অনুপস্থিত।",
            'absence',
            $student->id,
        );
    }

    private function enabled(string $key): bool
    {
        $value = $this->settings->get($key);

        return $value === null || $value === '' || $value === '1' || $value === 1 || $value === true;
    }
}
