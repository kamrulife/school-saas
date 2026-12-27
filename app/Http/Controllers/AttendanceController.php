<?php

namespace App\Http\Controllers;

use App\Events\AttendanceVoiceCallTriggered;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\DeviceAttendance;
use App\Models\Employee;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Services\AttendanceNotifier;
use App\Services\SiteSettings;
use App\Services\SmsService;
use App\Support\Lookups;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    public function index(Request $request, SiteSettings $settings): Response
    {
        $date = (string) $request->query('date', date('Y-m-d'));
        $classId = (int) $request->query('class_id');
        $sectionId = (int) $request->query('section_id');
        $view = in_array($request->query('view'), ['students', 'staff'], true)
            ? (string) $request->query('view')
            : 'students';
        $tab = in_array($request->query('tab'), ['present', 'absent', 'late', 'all'], true)
            ? (string) $request->query('tab')
            : 'all';

        $students = Student::with(['section:id,name', 'schoolClass:id,name'])
            ->where('status', 'active')
            ->when($classId, fn ($q) => $q->where('school_class_id', $classId))
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
            ->orderBy('school_class_id')
            ->orderBy('section_id')
            ->orderBy('roll_no')
            ->orderBy('name')
            ->get();

        $attendance = $students->isNotEmpty()
            ? Attendance::query()->where('date', $date)->whereIn('student_id', $students->pluck('id'))->get()->keyBy('student_id')
            : collect();

        $devices = $students->isNotEmpty()
            ? DeviceAttendance::query()->where('date', $date)->whereIn('student_id', $students->pluck('id'))->get()->keyBy('student_id')
            : collect();

        $rows = $students->map(function (Student $s) use ($attendance, $devices) {
            $att = $attendance->get($s->id);
            $dev = $devices->get($s->id);
            $status = $att?->status ?? ($dev ? 'present' : 'unmarked');
            $in = $dev?->clock_in?->format('H:i') ?? ($att?->in_time ? substr((string) $att->in_time, 0, 5) : null);
            $out = $dev?->clock_out?->format('H:i');

            return [
                'id' => $s->id,
                'student_uid' => $s->student_uid,
                'name' => $s->name,
                'roll_no' => $s->roll_no,
                'class_id' => $s->school_class_id,
                'class_name' => $s->schoolClass?->name ?? 'Unassigned',
                'section_name' => $s->section?->name,
                'status' => $status,
                'clock_in' => $in,
                'clock_out' => $out,
                'source' => $att?->source ?? ($dev ? 'device' : null),
                'has_phone' => (bool) $s->guardianPhone(),
            ];
        });

        $filterRows = function ($status) use ($rows) {
            return match ($status) {
                'present' => $rows->whereIn('status', ['present', 'late'])->values(),
                'late' => $rows->where('status', 'late')->values(),
                'absent' => $rows->whereIn('status', ['absent', 'unmarked'])->values(),
                default => $rows->values(),
            };
        };

        $activeRows = $filterRows($tab);

        $byClass = $activeRows
            ->groupBy(fn ($r) => ($r['class_name'] ?: 'Unassigned').($r['section_name'] ? ' — '.$r['section_name'] : ''))
            ->map(function ($group, $label) {
                $items = $group->values();

                return [
                    'label' => $label,
                    'class_id' => $items->first()['class_id'] ?? null,
                    'total' => $items->count(),
                    'present' => $items->whereIn('status', ['present', 'late'])->count(),
                    'late' => $items->where('status', 'late')->count(),
                    'absent' => $items->whereIn('status', ['absent', 'unmarked'])->count(),
                    'rows' => $items,
                ];
            })
            ->values();

        $present = $rows->whereIn('status', ['present', 'late'])->values();
        $late = $rows->where('status', 'late')->values();
        $absent = $rows->where('status', 'absent')->values();
        $unmarked = $rows->where('status', 'unmarked')->values();

        $employees = Employee::query()->where('status', 'active')->orderBy('name')->get();
        $staffAtt = $employees->isNotEmpty()
            ? StaffAttendance::query()->whereDate('date', $date)->whereIn('employee_id', $employees->pluck('id'))->get()->keyBy('employee_id')
            : collect();
        $staffDevices = $employees->isNotEmpty()
            ? DeviceAttendance::query()->where('date', $date)->whereIn('employee_id', $employees->pluck('id'))->get()->keyBy('employee_id')
            : collect();

        $staffRows = $employees->map(function (Employee $e) use ($staffAtt, $staffDevices) {
            $att = $staffAtt->get($e->id);
            $dev = $staffDevices->get($e->id);
            $status = $att?->status ?? ($dev ? 'present' : 'unmarked');
            $in = $dev?->clock_in?->format('H:i')
                ?? ($att?->in_time ? substr((string) $att->in_time, 0, 5) : null);
            $out = $dev?->clock_out?->format('H:i')
                ?? ($att?->out_time ? substr((string) $att->out_time, 0, 5) : null);

            return [
                'id' => $e->id,
                'name' => $e->name,
                'designation' => $e->designation,
                'department' => $e->department,
                'zk_user_id' => $e->zk_user_id,
                'status' => $status,
                'clock_in' => $in,
                'clock_out' => $out,
                'source' => $dev ? 'device' : ($att ? 'manual' : null),
            ];
        });

        $staffFilter = match ($tab) {
            'present' => $staffRows->whereIn('status', ['present', 'late'])->values(),
            'late' => $staffRows->where('status', 'late')->values(),
            'absent' => $staffRows->whereIn('status', ['absent', 'unmarked'])->values(),
            default => $staffRows->values(),
        };

        return Inertia::render('Admin/Attendance/Index', [
            'filters' => [
                'date' => $date,
                'class_id' => $classId ?: '',
                'section_id' => $sectionId ?: '',
                'tab' => $tab,
                'view' => $view,
            ],
            'summary' => [
                'total' => $rows->count(),
                'present' => $present->count(),
                'late' => $late->count(),
                'absent' => $absent->count(),
                'unmarked' => $unmarked->count(),
            ],
            'byClass' => $byClass,
            'staffSummary' => [
                'total' => $staffRows->count(),
                'present' => $staffRows->whereIn('status', ['present', 'late'])->count(),
                'late' => $staffRows->where('status', 'late')->count(),
                'absent' => $staffRows->where('status', 'absent')->count(),
                'unmarked' => $staffRows->where('status', 'unmarked')->count(),
            ],
            'staffRows' => $staffFilter,
            'recentPunches' => DeviceAttendance::query()
                ->with(['student:id,name,student_uid', 'employee:id,name'])
                ->whereDate('date', $date)
                ->orderByDesc('updated_at')
                ->limit(15)
                ->get()
                ->map(fn (DeviceAttendance $d) => [
                    'id' => $d->id,
                    'user_id' => $d->user_id,
                    'name' => $d->student?->name ?? $d->employee?->name ?? 'Unknown PIN',
                    'person_type' => $d->person_type,
                    'clock_in' => $d->clock_in?->format('H:i'),
                    'clock_out' => $d->clock_out?->format('H:i'),
                    'status' => $d->status,
                    'device_sn' => $d->device_sn,
                ]),
            'scanLogs' => $this->buildScanLogs($date),
            'settings' => [
                'late_after' => $settings->get('attendance_late_after') ?: '09:00',
                'sms_clock_in' => ($settings->get('attendance_sms_clock_in') ?? '1') !== '0',
                'sms_clock_out' => ($settings->get('attendance_sms_clock_out') ?? '1') !== '0',
                'sms_absent' => ($settings->get('attendance_sms_absent') ?? '1') !== '0',
                'sms_configured' => app(SmsService::class)->isConfigured(),
            ],
            'lookups' => Lookups::many(['classes', 'sections']),
        ]);
    }

    /** Simulate a ZK punch without Postman or a physical device. */
    public function simulateDevice(Request $request, ZkTecoController $zk): RedirectResponse
    {
        $data = $request->validate([
            'pin' => ['required', 'string', 'max:40'],
            'time' => ['nullable', 'date'],
        ]);

        $time = ! empty($data['time'])
            ? \Carbon\Carbon::parse($data['time'])
            : now();

        $row = $zk->applyPunch(trim($data['pin']), $time, 'ADMIN-TEST');

        $who = $row->person_type === 'student'
            ? 'Student'
            : ($row->person_type === 'staff' ? 'Staff' : 'Unknown PIN');

        $msg = $row->clock_out
            ? "{$who} punch OK — Clock Out {$row->clock_out->format('H:i')}"
            : "{$who} punch OK — Clock In {$row->clock_in?->format('H:i')}".($row->status === 'Late' ? ' (Late)' : '');

        if ($row->person_type === 'unknown') {
            return back()->with('error', 'Punch saved, but PIN matched no student/staff. Set ZKTeco PIN on the profile first. '.$msg);
        }

        Activity::record($request->user()->id, 'attendance.simulate', "Test device punch PIN {$data['pin']}");

        return back()->with('success', $msg.' Check the list below.');
    }

    public function settings(Request $request, SiteSettings $settings): RedirectResponse
    {
        $data = $request->validate([
            'late_after' => ['required', 'date_format:H:i'],
            'sms_clock_in' => ['boolean'],
            'sms_clock_out' => ['boolean'],
            'sms_absent' => ['boolean'],
        ]);

        $settings->set([
            'attendance_late_after' => $data['late_after'],
            'attendance_sms_clock_in' => ($data['sms_clock_in'] ?? false) ? '1' : '0',
            'attendance_sms_clock_out' => ($data['sms_clock_out'] ?? false) ? '1' : '0',
            'attendance_sms_absent' => ($data['sms_absent'] ?? false) ? '1' : '0',
        ]);

        Activity::record($request->user()->id, 'attendance.settings', 'Updated attendance SMS / late settings');

        return back()->with('success', 'Attendance settings saved.');
    }

    public function store(Request $request, SmsService $sms, AttendanceNotifier $notifier): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'notify' => ['boolean'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.student_id' => ['required', 'exists:students,id'],
            'rows.*.status' => ['required', 'in:present,absent,late,leave'],
        ]);

        $schoolId = (int) ($request->user()->school_id ?? 0);

        foreach ($data['rows'] as $row) {
            $existing = Attendance::query()
                ->where('student_id', $row['student_id'])
                ->where('date', $data['date'])
                ->first();

            $wasScannedPresent = $existing
                && $existing->source === 'scan'
                && in_array($existing->status, ['present', 'late'], true);

            if ($wasScannedPresent) {
                continue;
            }

            Attendance::updateOrCreate(
                ['student_id' => $row['student_id'], 'date' => $data['date']],
                ['status' => $row['status'], 'source' => 'manual', 'marked_by' => $request->user()->id],
            );

            $audioMap = [
                'present' => '/audio/attendance/present.mp3',
                'late' => '/audio/attendance/late.mp3',
                'absent' => '/audio/attendance/absent.mp3',
                'leave' => '/audio/attendance/leave.mp3',
            ];

            $student = Student::with(['school', 'branch'])
                ->find($row['student_id']);

            if ($student) {
                if (($data['notify'] ?? false) && $row['status'] === 'absent') {
                    $notifier->notifyAbsent($student, $data['date']);
                }

                $sid = (int) ($student->school_id ?? $schoolId);
                $dedupeKey = "attendance_call_dedupe:manual_save:{$sid}:{$data['date']}:{$student->id}:{$row['status']}";
                if (! \Illuminate\Support\Facades\Cache::add($dedupeKey, true, now()->addHours(12))) {
                    continue;
                }

                $site = app(SiteSettings::class);
                $logoUrl = $student->school?->logo
                    ? (str_starts_with($student->school->logo, 'http') || str_starts_with($student->school->logo, '/')
                        ? $student->school->logo
                        : asset('storage/'.$student->school->logo))
                    : $site->url($site->get('header_logo') ?: $site->get('light_logo') ?: $site->get('dark_logo'));

                $payload = [
                    'source' => 'manual_save',
                    'dedupe_key' => $dedupeKey,
                    'status' => $row['status'],
                    'audio_url' => $audioMap[$row['status']] ?? '/audio/attendance/present.mp3',
                    'student_id' => $student->id,
                    'student_name' => $student->name,
                    'student_photo' => $student->photo_url,
                    'school_id' => $sid,
                    'school_logo' => $logoUrl,
                    'school_name' => $student->school?->name ?: ($site->get('site_name') ?: ''),
                    'address' => $student->school?->address ?: ($site->get('school_address') ?: ($site->get('site_address') ?: '')),
                    'phone' => $student->school?->phone ?: ($site->get('school_phone') ?: ($site->get('phone') ?: ($site->get('site_phone') ?: ''))),
                    'branch_name' => $student->branch?->name ?? '',
                    'date' => $data['date'],
                    'triggered_at' => now()->toIso8601String(),
                ];

                \Illuminate\Support\Facades\Cache::put(
                    "attendance_call:{$sid}:{$student->id}",
                    $payload,
                    now()->addMinutes(5),
                );

                event(new AttendanceVoiceCallTriggered($sid, $student->id, $payload));
                try {
                    app(\App\Services\FcmV1Service::class)->sendAttendanceCall(
                        $sid,
                        $student->id,
                        $payload['school_name'] ?: 'Xeneex School',
                        ['date' => $data['date']]
                    );
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error('FCM attendance call dispatch failed', [
                        'school_id' => $sid,
                        'student_id' => $student->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        Activity::record($request->user()->id, 'attendance.saved', 'Saved attendance for '.$data['date']);

        return back()->with('success', 'Attendance saved.');
    }

    /** Mark unmarked students absent for the day and optionally SMS parents. */
    public function closeDay(Request $request, AttendanceNotifier $notifier): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'class_id' => ['nullable', 'exists:school_classes,id'],
            'section_id' => ['nullable', 'exists:sections,id'],
            'notify' => ['boolean'],
        ]);

        $students = Student::query()
            ->where('status', 'active')
            ->when(! empty($data['class_id']), fn ($q) => $q->where('school_class_id', $data['class_id']))
            ->when(! empty($data['section_id']), fn ($q) => $q->where('section_id', $data['section_id']))
            ->get();

        $marked = Attendance::query()
            ->where('date', $data['date'])
            ->whereIn('student_id', $students->pluck('id'))
            ->pluck('student_id')
            ->all();

        $count = 0;
        foreach ($students as $student) {
            if (in_array($student->id, $marked, true)) {
                continue;
            }

            Attendance::create([
                'student_id' => $student->id,
                'date' => $data['date'],
                'status' => 'absent',
                'source' => 'manual',
                'marked_by' => $request->user()->id,
            ]);
            $count++;

            if ($data['notify'] ?? false) {
                $notifier->notifyAbsent($student, $data['date']);
            }
        }

        Activity::record($request->user()->id, 'attendance.close', "Marked {$count} absent for {$data['date']}");

        return back()->with('success', "{$count} student(s) marked absent.".(($data['notify'] ?? false) ? ' SMS queued/sent.' : ''));
    }

    public function scan(Request $request, AttendanceNotifier $notifier): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40'],
            'date' => ['nullable', 'date'],
        ]);

        $rawCode = trim($data['code']);
        $isTeacherHint = false;
        if (str_contains($rawCode, '/teachers/')) {
            $rawCode = basename(parse_url($rawCode, PHP_URL_PATH) ?: $rawCode);
            $isTeacherHint = true;
        } elseif (preg_match('/^(TCH|EMP):/i', $rawCode)) {
            $rawCode = preg_replace('/^(TCH|EMP):/i', '', $rawCode);
            $isTeacherHint = true;
        } elseif (preg_match('/^EMP0*(\d+)$/i', $rawCode, $m)) {
            $rawCode = $m[1];
            $isTeacherHint = true;
        } elseif (str_contains($rawCode, '/id/')) {
            $rawCode = basename(parse_url($rawCode, PHP_URL_PATH) ?: $rawCode);
        }
        $uid = preg_replace('/^STU:/i', '', trim($rawCode));

        $student = null;
        if (! $isTeacherHint) {
            $student = Student::with(['school', 'branch', 'schoolClass:id,name', 'section:id,name'])
                ->where(function ($q) use ($uid) {
                    $q->where('student_uid', $uid);
                    if (ctype_digit($uid)) {
                        $q->orWhere('id', (int) $uid);
                    }
                })
                ->first();
        }

        if (! $student) {
            $employee = Employee::query()
                ->where(function ($q) use ($uid) {
                    $q->where('zk_user_id', $uid);
                    if (ctype_digit($uid)) {
                        $q->orWhere('id', (int) $uid);
                    }
                })
                ->first();

            if ($employee) {
                return $this->scanEmployee($request, $employee, $notifier);
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'duplicate' => false,
                    'message' => 'No student or teacher matches that ID.',
                ], 422);
            }

            return back()->withErrors(['code' => 'No student or teacher matches that ID.']);
        }

        $date = $data['date'] ?? date('Y-m-d');

        $studentPayload = [
            'id' => $student->id,
            'name' => $student->name,
            'student_uid' => $student->student_uid,
            'photo_url' => $student->photoUrl(),
            'class_name' => $student->schoolClass?->name,
            'section_name' => $student->section?->name,
            'roll_no' => $student->roll_no,
            'father_name' => $student->father_name,
            'address' => $student->present_address ?: $student->permanent_address,
            'phone' => $student->guardianPhone() ?: $student->phone,
        ];

        $existing = Attendance::query()
            ->where('student_id', $student->id)
            ->where('date', $date)
            ->first();

        $now = now('Asia/Dhaka');
        $isDuplicate = $existing && in_array($existing->status, ['present', 'late'], true);

        if ($isDuplicate) {
            $firstStatus = $existing->status;
            $firstScannedAt = $existing->in_time ? substr((string) $existing->in_time, 0, 5) : null;
            $responseStatus = 'already_present';
            $msg = "Already marked {$firstStatus} today for {$student->name}.";
        } else {
            $late = $notifier->isLate($now);
            $firstStatus = $late ? 'late' : 'present';
            $firstScannedAt = $now->format('H:i');
            $responseStatus = $firstStatus;

            Attendance::updateOrCreate(
                ['student_id' => $student->id, 'date' => $date],
                [
                    'status' => $firstStatus,
                    'source' => 'scan',
                    'in_time' => $now->format('H:i:s'),
                    'marked_by' => $request->user()->id,
                ],
            );

            dispatch(function () use ($student, $now, $late) {
                app(AttendanceNotifier::class)->notifyClockIn($student, $now, $late);
            })->afterResponse();

            $msg = "Marked {$student->name} {$firstStatus}.";
        }

        $sid = (int) ($student->school_id ?? ($request->user()->school_id ?? 0));
        $site = app(SiteSettings::class);
        $logoUrl = $student->school?->logo
            ? (str_starts_with($student->school->logo, 'http') || str_starts_with($student->school->logo, '/')
                ? $student->school->logo
                : asset('storage/'.$student->school->logo))
            : $site->url($site->get('header_logo') ?: $site->get('light_logo') ?: $site->get('dark_logo'));

        $scanAttemptId = (string) \Illuminate\Support\Str::uuid();
        $callPayload = [
            'scan_attempt_id' => $scanAttemptId,
            'status' => $firstStatus,
            'audio_url' => '/audio/attendance/'.($firstStatus === 'late' ? 'late.mp3' : 'present.mp3'),
            'student_id' => $student->id,
            'student_name' => $student->name,
            'student_photo' => $student->photoUrl(),
            'school_id' => $sid,
            'school_logo' => $logoUrl,
            'school_name' => $student->school?->name ?: ($site->get('site_name') ?: ''),
            'address' => $student->school?->address ?: ($site->get('school_address') ?: ($site->get('site_address') ?: '')),
            'phone' => $student->school?->phone ?: ($site->get('school_phone') ?: ($site->get('phone') ?: ($site->get('site_phone') ?: ''))),
            'branch_name' => $student->branch?->name ?? '',
            'date' => $date,
            'triggered_at' => $now->toIso8601String(),
        ];

        \Illuminate\Support\Facades\Cache::put(
            "attendance_call:{$sid}:{$student->id}",
            $callPayload,
            now()->addMinutes(5),
        );
        event(new AttendanceVoiceCallTriggered($sid, $student->id, $callPayload));

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'duplicate' => $isDuplicate,
                'status' => $responseStatus,
                'first_status' => $firstStatus,
                'first_scanned_at' => $firstScannedAt,
                'time' => $firstScannedAt,
                'scan_attempt_id' => $scanAttemptId,
                'student' => $studentPayload,
                'message' => $msg,
            ]);
        }

        return back()->with($isDuplicate ? 'warning' : 'success', $msg);
    }

    private function scanEmployee(Request $request, Employee $employee, AttendanceNotifier $notifier): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $date = (string) $request->input('date', date('Y-m-d'));
        $now = now('Asia/Dhaka');

        $existing = StaffAttendance::query()
            ->where('employee_id', $employee->id)
            ->whereDate('date', $date)
            ->first();

        $isDuplicate = $existing && in_array($existing->status, ['present', 'late'], true);
        if ($isDuplicate) {
            $firstStatus = $existing->status;
            $firstScannedAt = $existing->in_time ? substr((string) $existing->in_time, 0, 5) : null;
            $responseStatus = 'already_present';
            $msg = "Already marked {$firstStatus} today for {$employee->name}.";
        } else {
            $late = $notifier->isLate($now);
            $firstStatus = $late ? 'late' : 'present';
            $firstScannedAt = $now->format('H:i');
            $responseStatus = $firstStatus;

            $staffData = [
                'status' => $firstStatus,
                'source' => 'scan',
                'in_time' => $now->format('H:i:s'),
            ];
            if (\Illuminate\Support\Facades\Schema::hasColumn('staff_attendances', 'marked_by')) {
                $staffData['marked_by'] = $request->user()->id;
            }

            StaffAttendance::updateOrCreate(
                ['employee_id' => $employee->id, 'date' => $date],
                $staffData,
            );

            $msg = "Marked {$employee->name} {$firstStatus}.";
        }

        $profile = [
            'id' => $employee->id,
            'user_type' => 'teacher',
            'name' => $employee->name,
            'student_uid' => $employee->zk_user_id ?: 'TCH:'.$employee->id,
            'photo_url' => \App\Support\WebUploads::url($employee->photo),
            'class_name' => $employee->designation ?: 'Teacher / Staff',
            'section_name' => $employee->department,
            'roll_no' => null,
            'father_name' => null,
            'address' => $employee->address ?? null,
            'phone' => $employee->phone ?? null,
        ];

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'user_type' => 'teacher',
                'duplicate' => $isDuplicate,
                'status' => $responseStatus,
                'first_status' => $firstStatus,
                'first_scanned_at' => $firstScannedAt,
                'time' => $firstScannedAt,
                'student' => $profile,
                'message' => $msg,
            ]);
        }

        return back()->with($isDuplicate ? 'warning' : 'success', $msg);
    }

    private function buildScanLogs(string $date): array
    {
        $studentLogs = Attendance::query()
            ->with(['student:id,name,student_uid,photo,school_class_id,roll_no', 'student.schoolClass:id,name'])
            ->whereDate('date', $date)
            ->where('source', 'scan')
            ->orderByDesc('updated_at')
            ->limit(50)
            ->get()
            ->map(fn (Attendance $a) => [
                'id' => "stu-{$a->id}",
                'user_type' => 'student',
                'name' => $a->student?->name ?? 'Student',
                'avatar_url' => $a->student?->photoUrl(),
                'class_name' => $a->student?->schoolClass?->name,
                'roll_no' => $a->student?->roll_no,
                'status' => $a->status,
                'duplicate' => false,
                'time' => $a->in_time ? substr((string) $a->in_time, 0, 5) : '—',
                'ok' => true,
                'sort_at' => $a->updated_at?->timestamp ?? 0,
            ]);

        $staffLogs = \Illuminate\Support\Facades\Schema::hasColumn('staff_attendances', 'source')
            ? StaffAttendance::query()
                ->with('employee:id,name,zk_user_id,photo')
                ->whereDate('date', $date)
                ->where('source', 'scan')
                ->orderByDesc('updated_at')
                ->limit(50)
                ->get()
                ->map(fn (StaffAttendance $s) => [
                    'id' => "tch-{$s->id}",
                    'user_type' => 'teacher',
                    'name' => $s->employee?->name ?? 'Teacher',
                    'avatar_url' => \App\Support\WebUploads::url($s->employee?->photo),
                    'class_name' => null,
                    'roll_no' => null,
                    'status' => $s->status,
                    'duplicate' => false,
                    'time' => $s->in_time ? substr((string) $s->in_time, 0, 5) : '—',
                    'ok' => true,
                    'sort_at' => $s->updated_at?->timestamp ?? 0,
                ])
            : collect();

        return $studentLogs
            ->concat($staffLogs)
            ->sortByDesc('sort_at')
            ->values()
            ->take(50)
            ->all();
    }
}
