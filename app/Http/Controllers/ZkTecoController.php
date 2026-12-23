<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\DeviceAttendance;
use App\Models\Employee;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Services\AttendanceNotifier;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Throwable;

class ZkTecoController extends Controller
{
    /**
     * ZKTeco ADMS push endpoint.
     * Accepts JSON/form (SN, pin, time) or raw ATTLOG lines.
     */
    public function handlePushData(Request $request): Response
    {
        try {
            $sn = trim((string) (
                $request->input('SN')
                ?? $request->input('sn')
                ?? $request->query('SN')
                ?? $request->query('sn')
                ?? ''
            ));

            $punches = $this->extractPunches($request);

            // Device handshake / empty poll — ADMS expects plain OK.
            if ($punches === []) {
                if ($request->isMethod('get') || $request->boolean('handshake')) {
                    return $this->ok();
                }

                // Some firmware POSTs with only SN first.
                if ($sn !== '' && ! $request->filled('pin') && ! $request->filled('PIN') && $this->rawBody($request) === '') {
                    return $this->ok();
                }

                return $this->failed();
            }

            DB::transaction(function () use ($punches, $sn) {
                foreach ($punches as $punch) {
                    $this->applyPunch($punch['pin'], $punch['time'], $sn !== '' ? $sn : null);
                }
            });

            return $this->ok();
        } catch (Throwable $e) {
            report($e);

            return $this->failed();
        }
    }

    /** Apply one biometric punch (used by ADMS + admin test simulator). */
    public function applyPunch(string $pin, Carbon $time, ?string $deviceSn = 'ADMIN-TEST'): DeviceAttendance
    {
        $date = $time->toDateString();
        [$personType, $studentId, $employeeId] = $this->resolvePerson($pin);
        $notifier = app(AttendanceNotifier::class);

        $row = DeviceAttendance::query()->firstOrNew([
            'user_id' => $pin,
            'date' => $date,
        ]);

        $hadIn = (bool) $row->clock_in;
        $hadOut = (bool) $row->clock_out;
        $isNewIn = false;
        $isNewOut = false;

        $row->device_sn = $deviceSn ?? $row->device_sn;
        $row->person_type = $personType;
        $row->student_id = $studentId;
        $row->employee_id = $employeeId;

        if (! $row->clock_in) {
            $row->clock_in = $time;
            $isNewIn = true;
        } elseif ($time->greaterThan($row->clock_in)) {
            $row->clock_out = $time;
            $isNewOut = ! $hadOut;
        }

        $late = $row->clock_in instanceof Carbon && $notifier->isLate($row->clock_in);
        $row->status = $late ? 'Late' : 'Present';
        $row->save();

        $this->syncSchoolAttendance($row, $late);

        if ($studentId && ($isNewIn || $isNewOut)) {
            $student = Student::query()->find($studentId);
            if ($student) {
                if ($isNewIn && ! $hadIn) {
                    $notifier->notifyClockIn($student, $time, $late);
                }
                if ($isNewOut) {
                    $notifier->notifyClockOut($student, $time);
                }
            }
        }

        return $row->fresh();
    }

    /**
     * @return array{0: string, 1: ?int, 2: ?int}
     */
    private function resolvePerson(string $pin): array
    {
        $student = Student::query()
            ->where(function ($q) use ($pin) {
                $q->where('zk_user_id', $pin)->orWhere('student_uid', $pin);
            })
            ->first();

        if ($student) {
            return ['student', $student->id, null];
        }

        $employee = Employee::query()
            ->where(function ($q) use ($pin) {
                $q->where('zk_user_id', $pin);
                if (ctype_digit($pin)) {
                    $q->orWhere('id', (int) $pin);
                }
            })
            ->first();

        if ($employee) {
            return ['staff', null, $employee->id];
        }

        return ['unknown', null, null];
    }

    private function syncSchoolAttendance(DeviceAttendance $row, bool $late = false): void
    {
        $in = $row->clock_in?->format('H:i:s');
        $out = $row->clock_out?->format('H:i:s');
        $date = $row->date?->toDateString() ?? (string) $row->getAttribute('date');

        if ($row->student_id) {
            Attendance::query()->updateOrCreate(
                ['student_id' => $row->student_id, 'date' => $date],
                [
                    'status' => $late ? 'late' : 'present',
                    'in_time' => $in,
                    'source' => 'device',
                ],
            );
        }

        if ($row->employee_id) {
            StaffAttendance::query()->updateOrCreate(
                ['employee_id' => $row->employee_id, 'date' => $date],
                [
                    'status' => $late ? 'late' : 'present',
                    'in_time' => $in,
                    'out_time' => $out,
                    'note' => 'ZKTeco',
                ],
            );
        }
    }

    /**
     * @return list<array{pin: string, time: Carbon}>
     */
    private function extractPunches(Request $request): array
    {
        $pin = trim((string) (
            $request->input('pin')
            ?? $request->input('PIN')
            ?? $request->input('user_id')
            ?? ''
        ));
        $timeRaw = trim((string) (
            $request->input('time')
            ?? $request->input('Time')
            ?? $request->input('timestamp')
            ?? ''
        ));

        if ($pin !== '' && $timeRaw !== '') {
            return [['pin' => $pin, 'time' => Carbon::parse($timeRaw)]];
        }

        $body = $this->rawBody($request);
        if ($body === '') {
            return [];
        }

        $punches = [];
        foreach (preg_split('/\r\n|\r|\n/', $body) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, 'OPLOG')) {
                continue;
            }

            // ATTLOG: PIN \t TIME \t STATUS \t VERIFY \t ...
            $parts = preg_split('/\t+/', $line);
            if (count($parts) < 2) {
                $parts = preg_split('/\s{2,}|\s/', $line);
            }
            if (count($parts) < 2) {
                continue;
            }

            $linePin = trim((string) $parts[0]);
            $lineTime = trim((string) $parts[1]);
            if ($linePin === '' || $lineTime === '') {
                continue;
            }

            try {
                $punches[] = ['pin' => $linePin, 'time' => Carbon::parse($lineTime)];
            } catch (Throwable) {
                continue;
            }
        }

        return $punches;
    }

    private function rawBody(Request $request): string
    {
        $content = trim((string) $request->getContent());
        if ($content === '' || str_starts_with($content, '{') || str_contains($content, '=')) {
            // Ignore JSON / typical form-encoded bodies here; those use input().
            if (str_starts_with($content, '{') || (str_contains($content, '=') && ! str_contains($content, "\t"))) {
                return '';
            }
        }

        return $content;
    }

    private function ok(): Response
    {
        return response('OK', 200)->header('Content-Type', 'text/plain');
    }

    private function failed(): Response
    {
        return response('FAILED', 400)->header('Content-Type', 'text/plain');
    }
}
