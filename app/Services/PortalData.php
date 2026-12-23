<?php

namespace App\Services;

use App\Models\AdmissionApplication;
use App\Models\Attendance;
use App\Models\BookIssue;
use App\Models\ClassTest;
use App\Models\ClassTestMark;
use App\Models\DeviceAttendance;
use App\Models\Diary;
use App\Models\Exam;
use App\Models\Homework;
use App\Models\Invoice;
use App\Models\LiveClass;
use App\Models\Notice;
use App\Models\Routine;
use App\Models\Student;
use App\Models\StudentLeave;
use App\Models\Subject;
use App\Models\Employee;
use App\Models\TeacherSubject;
use App\Models\User;
use App\Models\WebDownload;
use App\Support\AcademicTranscript;
use App\Support\WebUploads;
use App\Services\Payments\PaymentGateways;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** Shared student-portal payloads (dashboard + sidebar pages). */
class PortalData
{
    public function __construct(
        private readonly PortalAccess $access,
        private readonly GradeBook $grades,
    ) {}

    /**
     * @return array{children: Collection, selected: ?int, student: ?Student, application: ?array}
     */
    public function resolve(Request $request): array
    {
        $user = $request->user();

        if ($user->role === User::ROLE_TEMP) {
            $application = AdmissionApplication::with('schoolClass:id,name')->where('temp_user_id', $user->id)->first();

            return [
                'children' => collect(),
                'selected' => null,
                'student' => null,
                'application' => $application ? [
                    'ref_no' => $application->ref_no,
                    'name' => $application->name,
                    'class_name' => $application->schoolClass?->name,
                    'status' => $application->status,
                    'list_status' => $application->list_status,
                    'exam_roll' => $application->exam_roll,
                    'fee_amount' => (float) $application->fee_amount,
                    'fee_paid' => (float) $application->fee_paid,
                ] : null,
            ];
        }

        $children = $this->access->studentsFor($user);
        $selected = (int) $request->query('student_id') ?: $children->first()?->id;
        $student = $selected ? $this->access->student($user, $selected) : null;

        if ($student) {
            $student->loadMissing(['academicSession', 'schoolClass', 'section', 'shift', 'group']);
        }

        return [
            'children' => $children,
            'selected' => $selected,
            'student' => $student,
            'application' => null,
        ];
    }

    public function childrenPayload(Collection $children): array
    {
        return $children->map(fn (Student $s) => [
            'id' => $s->id,
            'name' => $s->name,
            'student_uid' => $s->student_uid,
            'class_name' => $s->schoolClass?->name,
            'section_name' => $s->section?->name,
        ])->values()->all();
    }

    public function studentCard(?Student $student): ?array
    {
        if (! $student) {
            return null;
        }

        return [
            'id' => $student->id,
            'name' => $student->name,
            'name_bn' => $student->name_bn,
            'student_uid' => $student->student_uid,
            'photo_url' => $student->photoUrl(),
            'class_name' => $student->schoolClass?->name,
            'section_name' => $student->section?->name,
            'group_name' => $student->group?->name,
            'shift_name' => $student->shift?->name,
            'roll_no' => $student->roll_no,
            'session_name' => $student->academicSession?->name,
            'blood_group' => $student->blood_group,
            'phone' => $student->phone ?: $student->father_phone ?: $student->guardian_phone,
            'email' => $student->email,
            'gender' => $student->gender,
            'date_of_birth' => $student->date_of_birth?->toDateString(),
            'present_address' => $student->present_address,
            'father_name' => $student->father_name,
            'mother_name' => $student->mother_name,
        ];
    }

    public function notices(User $user, int $limit = 50, ?Student $student = null): array
    {
        $audience = $user->role === 'parent' ? ['all', 'parents'] : ['all', 'students'];

        return Notice::query()
            ->whereIn('audience', $audience)
            ->when($student?->school_class_id, function ($q) use ($student) {
                $q->where(fn ($w) => $w->whereNull('school_class_id')->orWhere('school_class_id', $student->school_class_id));
            })
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_on')
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['id', 'title', 'body', 'category', 'attachment', 'published_on', 'is_pinned'])
            ->map(fn (Notice $n) => $this->noticePayload($n))
            ->all();
    }

    public function noticeFor(User $user, int $id, ?Student $student = null): ?array
    {
        $audience = $user->role === 'parent' ? ['all', 'parents'] : ['all', 'students'];

        $notice = Notice::query()
            ->whereKey($id)
            ->whereIn('audience', $audience)
            ->when($student?->school_class_id, function ($q) use ($student) {
                $q->where(fn ($w) => $w->whereNull('school_class_id')->orWhere('school_class_id', $student->school_class_id));
            })
            ->first();

        return $notice ? $this->noticePayload($notice, true) : null;
    }

    private function noticePayload(Notice $n, bool $withBody = true): array
    {
        return [
            'id' => $n->id,
            'title' => $n->title,
            'body' => $withBody ? $n->body : null,
            'category' => filled($n->category) ? (string) $n->category : 'সাধারণ',
            'published_on' => $n->published_on?->toDateString(),
            'display_date' => $n->published_on?->format('F j, Y'),
            'is_pinned' => (bool) $n->is_pinned,
            'file_url' => WebUploads::url($n->attachment),
        ];
    }

    public function attendance(Student $student, ?string $from = null): array
    {
        $from ??= date('Y-m-01');

        return Attendance::where('student_id', $student->id)
            ->where('date', '>=', $from)
            ->orderByDesc('date')
            ->get(['date', 'status'])
            ->map(fn ($a) => ['date' => $a->date?->toDateString(), 'status' => $a->status])
            ->all();
    }

    public function deviceAttendance(Student $student, int $limit = 40): array
    {
        return DeviceAttendance::query()
            ->where('student_id', $student->id)
            ->orderByDesc('date')
            ->limit($limit)
            ->get()
            ->map(fn (DeviceAttendance $d) => [
                'date' => $d->date?->toDateString(),
                'clock_in' => $d->clock_in?->format('H:i'),
                'clock_out' => $d->clock_out?->format('H:i'),
                'status' => $d->status,
            ])->all();
    }

    public function homework(Student $student, int $limit = 30): array
    {
        $teachersBySubject = TeacherSubject::with(['employee:id,name,photo,designation', 'user:id,name,avatar'])
            ->where('school_class_id', $student->school_class_id)
            ->get()
            ->keyBy('subject_id');

        $today = now()->startOfDay();

        return Homework::with('subject:id,name')
            ->where('school_class_id', $student->school_class_id)
            ->where(fn ($q) => $q->whereNull('section_id')->orWhere('section_id', $student->section_id))
            ->orderByDesc('due_on')
            ->limit($limit)
            ->get()
            ->map(function (Homework $h) use ($teachersBySubject, $today) {
                $assign = $teachersBySubject->get($h->subject_id);
                $emp = $assign?->employee;
                $due = $h->due_on?->copy()->startOfDay();
                $days = $due ? (int) round(($due->getTimestamp() - $today->getTimestamp()) / 86400) : null;

                return [
                    'id' => $h->id,
                    'title' => $h->title,
                    'description' => $h->description,
                    'due_on' => $h->due_on?->toDateString(),
                    'subject' => $h->subject?->name,
                    'teacher' => $emp?->name ?: $assign?->user?->name,
                    'teacher_photo' => WebUploads::url($emp?->photo) ?: $assign?->user?->avatarUrl(),
                    'teacher_designation' => $emp?->designation,
                    'due_state' => $days === null ? 'none' : ($days < 0 ? 'overdue' : ($days <= 2 ? 'soon' : 'ok')),
                    'due_label' => $days === null
                        ? null
                        : ($days < 0
                            ? abs($days).' দিন পেরিয়েছে'
                            : ($days === 0 ? 'আজ জমা' : ($days === 1 ? 'কাল জমা' : $days.' দিন বাকি'))),
                ];
            })->all();
    }

    public function routine(Student $student): array
    {
        return Routine::with(['subject:id,name', 'employee:id,name,photo,designation'])
            ->where('school_class_id', $student->school_class_id)
            ->where(fn ($q) => $q->whereNull('section_id')->orWhere('section_id', $student->section_id))
            ->orderBy('day')->orderBy('starts_at')
            ->get()
            ->map(fn (Routine $r) => [
                'day' => (int) $r->day,
                'starts_at' => substr((string) $r->starts_at, 0, 5),
                'ends_at' => substr((string) $r->ends_at, 0, 5),
                'subject' => $r->subject?->name,
                'teacher' => $r->employee?->name,
                'teacher_photo' => WebUploads::url($r->employee?->photo),
                'teacher_designation' => $r->employee?->designation,
                'room' => $r->room,
                'meeting_url' => $r->meeting_url,
            ])->all();
    }

    /** Scheduled Zoom / manual live classes for the student's class (+ optional routine links). */
    public function liveClasses(Student $student): array
    {
        $today = now()->toDateString();

        $scheduled = LiveClass::query()
            ->with(['subject:id,name', 'creator:id,name'])
            ->where('school_class_id', $student->school_class_id)
            ->where(fn ($q) => $q->whereNull('section_id')->orWhere('section_id', $student->section_id))
            ->where('status', '!=', 'cancelled')
            ->whereDate('date', '>=', $today)
            ->orderBy('date')
            ->orderBy('starts_at')
            ->limit(50)
            ->get()
            ->map(function (LiveClass $c) use ($today) {
                $date = $c->date?->toDateString();
                $isToday = $date === $today;

                return [
                    'id' => 'lc-'.$c->id,
                    'source' => 'live',
                    'title' => $c->title,
                    'subject' => $c->subject?->name,
                    'date' => $date,
                    'starts_at' => substr((string) $c->starts_at, 0, 5),
                    'ends_at' => substr((string) $c->ends_at, 0, 5),
                    'teacher' => $c->creator?->name,
                    'meeting_url' => $c->join_url,
                    'meeting_password' => $c->meeting_password,
                    'remarks' => $c->remarks,
                    'provider' => $c->provider,
                    'is_today' => $isToday,
                ];
            })
            ->all();

        $fromRoutine = collect($this->routine($student))
            ->filter(fn ($r) => filled($r['meeting_url'] ?? null))
            ->map(fn ($r, $i) => [
                'id' => 'rt-'.$i,
                'source' => 'routine',
                'title' => $r['subject'] ?: 'লাইভ ক্লাস',
                'subject' => $r['subject'],
                'date' => null,
                'day' => $r['day'],
                'starts_at' => $r['starts_at'],
                'ends_at' => $r['ends_at'],
                'teacher' => $r['teacher'],
                'meeting_url' => $r['meeting_url'],
                'meeting_password' => null,
                'remarks' => null,
                'provider' => 'manual',
                'is_today' => (int) $r['day'] === (int) now()->dayOfWeek,
            ])
            ->values()
            ->all();

        return array_values(array_merge($scheduled, $fromRoutine));
    }

    public function results(Student $student): array
    {
        return Exam::where('is_published', true)
            ->where('academic_session_id', $student->academic_session_id)
            ->where(fn ($q) => $q->whereNull('school_class_id')->orWhere('school_class_id', $student->school_class_id))
            ->orderByDesc('id')
            ->get()
            ->map(function (Exam $exam) use ($student) {
                $sheet = $this->grades->sheet($exam, $student);
                $hasMarks = collect($sheet['rows'])->contains(fn ($row) => $row['marks'] !== null || $row['is_absent']);
                if (! $hasMarks) {
                    return null;
                }

                return [
                    'exam_id' => $exam->id,
                    'name' => $exam->name,
                    'gpa' => $sheet['gpa'],
                    'failed' => $sheet['failed'],
                    'rows' => $sheet['rows'],
                    'transcript' => AcademicTranscript::present($exam, $student, $sheet),
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    /** @return list<array<string, mixed>> */
    public function classTests(Student $student, ?int $limit = null): array
    {
        $query = ClassTest::with('subject:id,name')
            ->where('school_class_id', $student->school_class_id)
            ->when($student->section_id, fn ($q) => $q->where(fn ($w) => $w->whereNull('section_id')->orWhere('section_id', $student->section_id)))
            ->orderByDesc('test_on')
            ->orderByDesc('id');

        if ($limit) {
            $query->limit($limit);
        }

        $tests = $query->get();
        $marks = ClassTestMark::where('student_id', $student->id)
            ->whereIn('class_test_id', $tests->pluck('id'))
            ->get()
            ->keyBy('class_test_id');

        return $tests->map(function (ClassTest $test) use ($marks) {
            $mark = $marks->get($test->id);

            return [
                'id' => $test->id,
                'name' => $test->name,
                'subject' => $test->subject?->name,
                'test_on' => $test->test_on?->toDateString(),
                'full_marks' => $test->full_marks,
                'pass_marks' => $test->pass_marks,
                'marks' => $mark && ! $mark->is_absent ? $mark->marks : null,
                'is_absent' => (bool) ($mark->is_absent ?? false),
                'has_mark' => $mark !== null,
            ];
        })->all();
    }

    public function invoices(Student $student): array
    {
        return Invoice::with('feeHead:id,name')
            ->where('student_id', $student->id)
            ->latest()
            ->get()
            ->map(fn (Invoice $i) => [
                'id' => $i->id,
                'invoice_no' => $i->invoice_no,
                'title' => $i->title,
                'period' => $i->period,
                'fee_head' => $i->feeHead?->name,
                'amount' => $i->amount,
                'discount' => $i->discount,
                'paid' => $i->paid,
                'due' => $i->due(),
                'status' => $i->status,
                'due_on' => $i->due_on?->toDateString(),
            ])->all();
    }

    public function leaves(Student $student, int $limit = 20): array
    {
        return StudentLeave::where('student_id', $student->id)->latest()->limit($limit)->get()->map(fn (StudentLeave $l) => [
            'id' => $l->id,
            'type' => $l->type ?: 'casual',
            'from_date' => $l->from_date?->toDateString(),
            'to_date' => $l->to_date?->toDateString(),
            'days' => $l->days(),
            'reason' => $l->reason,
            'details' => $l->details,
            'status' => $l->status,
            'admin_note' => $l->admin_note,
            'has_attachment' => $l->hasAttachment(),
            'attachment_url' => $l->hasAttachment() ? "/portal/leaves/{$l->id}/attachment" : null,
            'applied_on' => $l->created_at?->toDateString(),
        ])->all();
    }

    public function diaries(Student $student, int $limit = 30): array
    {
        return Diary::query()
            ->where('school_class_id', $student->school_class_id)
            ->where(fn ($q) => $q->whereNull('section_id')->orWhere('section_id', $student->section_id))
            ->orderByDesc('entry_date')
            ->limit($limit)
            ->get(['id', 'title', 'body', 'entry_date'])
            ->map(fn (Diary $d) => [
                'id' => $d->id,
                'title' => $d->title,
                'body' => $d->body,
                'entry_date' => $d->entry_date?->toDateString(),
            ])->all();
    }

    public function downloads(int $limit = 40): array
    {
        return WebDownload::query()
            ->orderByDesc('published_on')
            ->limit($limit)
            ->get()
            ->map(fn (WebDownload $d) => [
                'id' => $d->id,
                'title' => $d->title,
                'category' => $d->category,
                'published_on' => $d->published_on?->toDateString(),
                'file_url' => WebUploads::url($d->file),
            ])->all();
    }

    /** Exams a student can open admit cards for. */
    public function admitExams(Student $student, int $limit = 20): array
    {
        return Exam::query()
            ->where(fn ($q) => $q->whereNull('school_class_id')->orWhere('school_class_id', $student->school_class_id))
            ->when(
                $student->academic_session_id,
                fn ($q) => $q->where(fn ($w) => $w->whereNull('academic_session_id')->orWhere('academic_session_id', $student->academic_session_id)),
            )
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['id', 'name', 'starts_on', 'ends_on'])
            ->map(fn (Exam $e) => [
                'id' => $e->id,
                'name' => $e->name,
                'starts_on' => $e->starts_on?->toDateString(),
                'ends_on' => $e->ends_on?->toDateString(),
            ])->all();
    }

    public function bookIssues(Student $student): array
    {
        $today = now()->startOfDay();

        return BookIssue::with('book:id,title,author,category')
            ->where('student_id', $student->id)
            ->orderByDesc('id')
            ->get()
            ->map(function (BookIssue $b) use ($today) {
                $open = $b->returned_on === null;
                $dueDate = $b->due_on?->copy()->startOfDay();
                $overdue = $open && $dueDate && $dueDate->lt($today);

                return [
                    'id' => $b->id,
                    'book' => $b->book?->title,
                    'author' => $b->book?->author,
                    'category' => $b->book?->category,
                    'issued_on' => $b->issued_on?->toDateString(),
                    'due_on' => $b->due_on?->toDateString(),
                    'returned_on' => $b->returned_on?->toDateString(),
                    'fine' => (float) ($b->fine ?? 0),
                    'due' => $open,
                    'overdue' => $overdue,
                    'status' => $open ? ($overdue ? 'overdue' : 'open') : 'returned',
                ];
            })->all();
    }

    public function subjects(Student $student): array
    {
        return Subject::query()
            ->where(fn ($q) => $q
                ->where('school_class_id', $student->school_class_id)
                ->orWhereNull('school_class_id'))
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'school_class_id'])
            ->unique(fn (Subject $s) => mb_strtolower(trim($s->name)))
            ->values()
            ->map(fn (Subject $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'code' => $s->code,
            ])->all();
    }

    public function teachers(Student $student): array
    {
        $fromAssignments = TeacherSubject::with([
            'employee:id,name,phone,designation,photo,user_id',
            'user:id,name,avatar',
            'subject:id,name',
        ])
            ->where('school_class_id', $student->school_class_id)
            ->get()
            ->map(function (TeacherSubject $t) {
                $emp = $t->employee;
                $name = $emp?->name ?: $t->user?->name;
                if (! filled($name)) {
                    return null;
                }

                return [
                    'name' => $name,
                    'phone' => (string) ($emp?->phone ?: ''),
                    'designation' => (string) ($emp?->designation ?: $t->subject?->name ?: ''),
                    'subject' => $t->subject?->name,
                    'photo' => WebUploads::url($emp?->photo) ?: $t->user?->avatarUrl(),
                ];
            })
            ->filter();

        $fromRoutine = Routine::with(['subject:id,name', 'employee:id,name,phone,designation,photo'])
            ->where('school_class_id', $student->school_class_id)
            ->where(fn ($q) => $q->whereNull('section_id')->orWhere('section_id', $student->section_id))
            ->whereNotNull('employee_id')
            ->get()
            ->map(function (Routine $r) {
                $emp = $r->employee;
                if (! $emp || ! filled($emp->name)) {
                    return null;
                }

                return [
                    'name' => $emp->name,
                    'phone' => (string) ($emp->phone ?: ''),
                    'designation' => (string) ($emp->designation ?: $r->subject?->name ?: ''),
                    'subject' => $r->subject?->name,
                    'photo' => WebUploads::url($emp->photo),
                ];
            })
            ->filter();

        return $fromAssignments->concat($fromRoutine)
            ->unique(fn ($t) => mb_strtolower(trim((string) ($t['name'] ?? ''))))
            ->sortBy('name')
            ->values()
            ->all();
    }

    public function paymentGateways(): array
    {
        return app(PaymentGateways::class)->enabled();
    }

    public function latestGpa(Student $student): ?float
    {
        $first = collect($this->results($student))->first();

        return $first ? (float) $first['gpa'] : null;
    }
}
