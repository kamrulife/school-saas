<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\AdmissionApplication;
use App\Models\Attendance;
use App\Models\Book;
use App\Models\BookIssue;
use App\Models\Employee;
use App\Models\Exam;
use App\Models\Homework;
use App\Models\Hostel;
use App\Models\Invoice;
use App\Models\LeaveRequest;
use App\Models\Message;
use App\Models\Notice;
use App\Models\Payment;
use App\Models\Payroll;
use App\Models\Routine;
use App\Models\SchoolClass;
use App\Models\SmsLog;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\StudentPromotion;
use App\Models\Transaction;
use App\Models\TransportRoute;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * School-wide numbers for the admin dashboard. Aggregations stay in PHP on
 * narrow column sets so SQLite (tests) and MySQL behave the same.
 */
class SchoolMetricsService
{
    /** @return array<string, mixed> */
    public function dashboard(User $user): array
    {
        $today = CarbonImmutable::today();

        return [
            'session' => AcademicSession::query()->where('is_current', true)->value('name'),
            'stats' => $this->stats($today),
            'attendanceChart' => $this->attendanceChart($today->subDays(13), $today),
            'feesChart' => $this->feesChart($today),
            'studentsByClass' => $this->studentsByClass(),
            'gender' => $this->gender(),
            'feeStatus' => $this->feeStatus(),
            'modules' => $this->modules($user),
            'actions' => $this->actions($user),
            'recentAdmissions' => $this->recentAdmissions(),
            'recentPayments' => $this->recentPayments(),
            'recentNotices' => $this->recentNotices(),
        ];
    }

    /** @return list<array{key: string, label: string, value: float|int, format: string, href: string, hint: string}> */
    private function stats(CarbonImmutable $today): array
    {
        $schoolId = app(\App\Services\SchoolContext::class)->id();
        $students = $schoolId ? Student::query()->where('status', 'active')->count() : 0;
        $staff = $schoolId ? Employee::query()->where('status', 'active')->count() : 0;
        if ($schoolId && $staff === 0) {
            $staff = User::query()
                ->whereNotNull('school_id')
                ->where('school_id', $schoolId)
                ->whereIn('role', User::STAFF_ROLES)
                ->count();
        }

        $marked = Attendance::query()->whereDate('date', $today->toDateString())->count();
        $present = Attendance::query()->whereDate('date', $today->toDateString())->whereIn('status', ['present', 'late'])->count();
        $attendance = $marked > 0 ? round($present / $marked * 100, 1) : 0.0;

        $due = round((float) Invoice::query()
            ->whereIn('status', ['unpaid', 'partial'])
            ->get(['amount', 'discount', 'paid'])
            ->sum(fn (Invoice $invoice) => max(0, $invoice->amount - $invoice->discount - $invoice->paid)), 2);

        $collected = round((float) Payment::query()
            ->whereBetween('paid_on', [$today->startOfMonth()->toDateString(), $today->toDateString()])
            ->sum('amount'), 2);

        return [
            ['key' => 'students', 'label' => 'Students', 'value' => $students, 'format' => 'number', 'href' => '/students', 'hint' => 'Active on roll'],
            ['key' => 'staff', 'label' => 'Staff', 'value' => $staff, 'format' => 'number', 'href' => '/r/employees', 'hint' => 'Active employees'],
            ['key' => 'attendance', 'label' => "Today's attendance", 'value' => $attendance, 'format' => 'percent', 'href' => '/attendance', 'hint' => $marked ? "{$present} of {$marked} marked" : 'No marking yet'],
            ['key' => 'collected', 'label' => 'Fees this month', 'value' => $collected, 'format' => 'currency', 'href' => '/fees', 'hint' => $today->format('F Y')],
            ['key' => 'due', 'label' => 'Fees due', 'value' => $due, 'format' => 'currency', 'href' => '/dues', 'hint' => 'Unpaid + partial'],
            ['key' => 'admissions', 'label' => 'Pending admissions', 'value' => AdmissionApplication::query()->where('status', 'pending')->count(), 'format' => 'number', 'href' => '/admissions', 'hint' => 'Awaiting review'],
            ['key' => 'exams', 'label' => 'Upcoming exams', 'value' => Exam::query()->whereDate('starts_on', '>=', $today->toDateString())->count(), 'format' => 'number', 'href' => '/r/exams', 'hint' => 'From today'],
            ['key' => 'notices', 'label' => 'Notices', 'value' => Notice::query()->count(), 'format' => 'number', 'href' => '/r/notices', 'hint' => 'All published'],
        ];
    }

    /** @return array{labels: list<string>, series: list<array{name: string, data: list<int>, color: string}>} */
    private function attendanceChart(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $rows = Attendance::query()
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->get(['date', 'status'])
            ->groupBy(fn (Attendance $row) => $row->date->format('Y-m-d'));

        $labels = [];
        $present = [];
        $absent = [];

        for ($day = $from; $day->lte($to); $day = $day->addDay()) {
            $bucket = $rows->get($day->format('Y-m-d'), collect());
            $labels[] = $day->format('M j');
            $present[] = $bucket->whereIn('status', ['present', 'late'])->count();
            $absent[] = $bucket->where('status', 'absent')->count();
        }

        return [
            'labels' => $labels,
            'series' => [
                ['name' => 'Present', 'data' => $present, 'color' => '#10b981'],
                ['name' => 'Absent', 'data' => $absent, 'color' => '#f43f5e'],
            ],
        ];
    }

    /** @return array{labels: list<string>, series: list<array{name: string, data: list<float>, color: string, format: string}>} */
    private function feesChart(CarbonImmutable $today): array
    {
        $from = $today->startOfMonth()->subMonths(5);
        $rows = Payment::query()
            ->whereBetween('paid_on', [$from->toDateString(), $today->toDateString()])
            ->get(['paid_on', 'amount'])
            ->groupBy(fn (Payment $row) => $row->paid_on->format('Y-m'));

        $labels = [];
        $collected = [];

        for ($month = $from; $month->lte($today); $month = $month->addMonth()) {
            $bucket = $rows->get($month->format('Y-m'), collect());
            $labels[] = $month->format('M Y');
            $collected[] = round((float) $bucket->sum('amount'), 2);
        }

        return [
            'labels' => $labels,
            'series' => [
                ['name' => 'Collected', 'data' => $collected, 'color' => '#006A4E', 'format' => 'currency'],
            ],
        ];
    }

    /** @return list<array{label: string, value: int}> */
    private function studentsByClass(): array
    {
        return SchoolClass::query()
            ->orderBy('position')
            ->withCount(['students' => fn ($q) => $q->where('status', 'active')])
            ->get()
            ->map(fn (SchoolClass $class) => [
                'label' => $class->name,
                'value' => (int) $class->students_count,
            ])
            ->all();
    }

    /** @return list<array{key: string, label: string, value: int}> */
    private function gender(): array
    {
        $counts = Student::query()->where('status', 'active')->get(['gender'])->countBy('gender');

        return collect(['male' => 'Boys', 'female' => 'Girls', 'other' => 'Other'])
            ->map(fn (string $label, string $key) => [
                'key' => $key,
                'label' => $label,
                'value' => (int) ($counts[$key] ?? 0),
            ])
            ->values()
            ->all();
    }

    /** @return list<array{key: string, label: string, value: int}> */
    private function feeStatus(): array
    {
        $counts = Invoice::query()->get(['status'])->countBy('status');

        return collect(['paid' => 'Paid', 'partial' => 'Partial', 'unpaid' => 'Unpaid'])
            ->map(fn (string $label, string $key) => [
                'key' => $key,
                'label' => $label,
                'value' => (int) ($counts[$key] ?? 0),
            ])
            ->values()
            ->all();
    }

    /** @return list<array{name: string, href: string}> */
    private function actions(User $user): array
    {
        $all = [
            ['name' => 'Admit student', 'href' => '/students/create', 'roles' => ['admin', 'teacher', 'accountant']],
            ['name' => 'Review applications', 'href' => '/admissions', 'roles' => ['admin']],
            ['name' => 'Take attendance', 'href' => '/attendance', 'roles' => ['admin', 'teacher']],
            ['name' => 'Enter marks', 'href' => '/marks', 'roles' => ['admin', 'teacher']],
            ['name' => 'Collect fee', 'href' => '/fees', 'roles' => ['admin', 'accountant']],
            ['name' => 'Send SMS', 'href' => '/sms', 'roles' => ['admin', 'teacher', 'accountant', 'staff']],
        ];

        return collect($all)
            ->filter(fn (array $item) => $user->hasRole(...$item['roles']))
            ->map(fn (array $item) => ['name' => $item['name'], 'href' => $item['href']])
            ->values()
            ->all();
    }

    /**
     * All shortcuts in one list so the dashboard shows a single grid.
     *
     * @return list<array{name: string, href: string, count: int, hint: string}>
     */
    private function modules(User $user): array
    {
        $issued = BookIssue::query()->whereNull('returned_on')->count();

        $catalog = [
            ['name' => 'Students', 'href' => '/students', 'count' => Student::query()->count(), 'hint' => 'All records', 'roles' => ['admin', 'teacher', 'accountant']],
            ['name' => 'Admissions', 'href' => '/admissions', 'count' => AdmissionApplication::query()->where('status', 'pending')->count(), 'hint' => 'Pending', 'roles' => ['admin']],
            ['name' => 'Academics', 'href' => '/academics', 'count' => SchoolClass::query()->count(), 'hint' => 'Classes', 'roles' => ['admin']],
            ['name' => 'Promotions', 'href' => '/promotions', 'count' => StudentPromotion::query()->count(), 'hint' => 'Moves recorded', 'roles' => ['admin']],
            ['name' => 'Testimonials', 'href' => '/print/testimonials', 'count' => Student::query()->where('status', 'active')->count(), 'hint' => 'Generate testimonial', 'roles' => ['admin']],
            ['name' => 'Card settings', 'href' => '/settings/certificate', 'count' => 0, 'hint' => 'Certificate, marksheet, admit & ID', 'roles' => ['admin']],
            ['name' => 'ID cards & print', 'href' => '/print', 'count' => Student::query()->where('status', 'active')->count(), 'hint' => 'Ready to print', 'roles' => ['admin']],
            ['name' => 'Exams', 'href' => '/r/exams', 'count' => Exam::query()->count(), 'hint' => 'All exams', 'roles' => ['admin', 'teacher']],
            ['name' => 'Marks', 'href' => '/marks', 'count' => 0, 'hint' => 'Entry sheet', 'roles' => ['admin', 'teacher']],
            ['name' => 'Results', 'href' => '/results', 'count' => Exam::query()->where('is_published', true)->count(), 'hint' => 'Published', 'roles' => ['admin', 'teacher']],
            ['name' => 'Attendance', 'href' => '/attendance', 'count' => Attendance::query()->whereDate('date', now()->toDateString())->count(), 'hint' => 'Marked today', 'roles' => ['admin', 'teacher']],
            ['name' => 'Assignments', 'href' => '/r/homework', 'count' => Homework::query()->count(), 'hint' => 'Assigned', 'roles' => ['admin', 'teacher']],
            ['name' => 'Exam routine', 'href' => '/r/exam-routines', 'count' => 0, 'hint' => 'Slots', 'roles' => ['admin', 'teacher']],
            ['name' => 'Daily diary', 'href' => '/r/diaries', 'count' => 0, 'hint' => 'Class notes', 'roles' => ['admin', 'teacher']],
            ['name' => 'Teacher desk', 'href' => '/teacher', 'count' => 0, 'hint' => 'My classes', 'roles' => ['admin', 'teacher']],
            ['name' => 'Timetable', 'href' => '/timetable', 'count' => Routine::query()->count(), 'hint' => 'Periods', 'roles' => ['admin', 'teacher']],
            ['name' => 'Fees', 'href' => '/fees', 'count' => Invoice::query()->whereIn('status', ['unpaid', 'partial'])->count(), 'hint' => 'Open invoices', 'roles' => ['admin', 'accountant']],
            ['name' => 'Due list', 'href' => '/dues', 'count' => Invoice::query()->whereIn('status', ['unpaid', 'partial'])->count(), 'hint' => 'Outstanding', 'roles' => ['admin', 'accountant']],
            ['name' => 'Income & expenses', 'href' => '/r/transactions', 'count' => Transaction::query()->count(), 'hint' => 'Ledger rows', 'roles' => ['admin', 'accountant']],
            ['name' => 'Account heads', 'href' => '/r/account-heads', 'count' => 0, 'hint' => 'Ledger heads', 'roles' => ['admin', 'accountant']],
            ['name' => 'Accounts', 'href' => '/accounts', 'count' => 0, 'hint' => 'Summary', 'roles' => ['admin', 'accountant']],
            ['name' => 'Inventory', 'href' => '/inventory', 'count' => 0, 'hint' => 'Stock & purchases', 'roles' => ['admin', 'accountant']],
            ['name' => 'Employees', 'href' => '/r/employees', 'count' => Employee::query()->count(), 'hint' => 'All staff', 'roles' => ['admin']],
            ['name' => 'Leave', 'href' => '/r/leaves', 'count' => LeaveRequest::query()->where('status', 'pending')->count(), 'hint' => 'Pending', 'roles' => ['admin']],
            ['name' => 'Payroll', 'href' => '/payroll', 'count' => Payroll::query()->where('status', 'pending')->count(), 'hint' => 'Unpaid slips', 'roles' => ['admin']],
            ['name' => 'Staff attendance', 'href' => '/r/staff-attendance', 'count' => StaffAttendance::query()->whereDate('date', now()->toDateString())->count(), 'hint' => 'Marked today', 'roles' => ['admin']],
            ['name' => 'Notices', 'href' => '/r/notices', 'count' => Notice::query()->count(), 'hint' => 'Board', 'roles' => ['admin', 'teacher', 'accountant', 'staff']],
            ['name' => 'Messages', 'href' => '/messages', 'count' => Message::query()->count(), 'hint' => 'Inbox', 'roles' => ['admin', 'teacher', 'accountant', 'staff']],
            ['name' => 'SMS', 'href' => '/sms', 'count' => SmsLog::query()->count(), 'hint' => 'Log', 'roles' => ['admin', 'teacher', 'accountant', 'staff']],
            ['name' => 'Library', 'href' => '/library', 'count' => $issued, 'hint' => $issued ? 'Issued now' : (Book::query()->count().' books'), 'roles' => ['admin', 'teacher', 'accountant', 'staff']],
            ['name' => 'Transport', 'href' => '/r/transport-routes', 'count' => TransportRoute::query()->count(), 'hint' => 'Routes', 'roles' => ['admin', 'teacher', 'accountant', 'staff']],
            ['name' => 'Hostels', 'href' => '/r/hostels', 'count' => Hostel::query()->count(), 'hint' => 'Boarding', 'roles' => ['admin', 'teacher', 'accountant', 'staff']],
            ['name' => 'Holidays', 'href' => '/r/holidays', 'count' => 0, 'hint' => 'Calendar', 'roles' => ['admin', 'teacher', 'accountant', 'staff']],
            ['name' => 'Student leave', 'href' => '/leaves/students', 'count' => 0, 'hint' => 'Applications', 'roles' => ['admin']],
            ['name' => 'ID & roll', 'href' => '/tools/id-roll', 'count' => 0, 'hint' => 'Bulk numbers', 'roles' => ['admin']],
            ['name' => 'Roles', 'href' => '/roles', 'count' => 0, 'hint' => 'Custom roles', 'roles' => ['admin']],
            ['name' => 'Backup', 'href' => '/backup', 'count' => 0, 'hint' => 'Database copy', 'roles' => ['admin']],
            ['name' => 'Result control', 'href' => '/results/control', 'count' => 0, 'hint' => 'Exam desk', 'roles' => ['admin']],
            ['name' => 'Point control', 'href' => '/points', 'count' => 0, 'hint' => 'GPA scale', 'roles' => ['admin']],
            ['name' => 'Registration', 'href' => '/registration', 'count' => AdmissionApplication::query()->where('status', 'pending')->count(), 'hint' => 'Pending', 'roles' => ['admin']],
            ['name' => 'Temporary admission', 'href' => '/admissions/temp', 'count' => 0, 'hint' => 'Temp logins', 'roles' => ['admin']],
            ['name' => 'Card information', 'href' => '/cards', 'count' => 0, 'hint' => 'ID cards', 'roles' => ['admin']],
            ['name' => 'Question papers', 'href' => '/question-papers', 'count' => 0, 'hint' => 'Bank → print', 'roles' => ['admin', 'teacher']],
            ['name' => 'Push notification', 'href' => '/push', 'count' => 0, 'hint' => 'Send', 'roles' => ['admin']],
            ['name' => 'Visitor portal', 'href' => '/r/visitors', 'count' => 0, 'hint' => 'Gate log', 'roles' => ['admin', 'teacher', 'accountant', 'staff']],
            ['name' => 'Control panel', 'href' => '/control', 'count' => 0, 'hint' => 'Setup', 'roles' => ['admin']],
        ];

        return collect($catalog)
            ->filter(fn (array $item) => $user->hasRole(...$item['roles']))
            ->map(fn (array $item) => [
                'name' => $item['name'],
                'href' => $item['href'],
                'count' => $item['count'],
                'hint' => $item['hint'],
            ])
            ->values()
            ->all();
    }

    /** @return list<array<string, mixed>> */
    private function recentAdmissions(): array
    {
        return AdmissionApplication::query()
            ->with('schoolClass:id,name')
            ->latest()
            ->limit(6)
            ->get()
            ->map(fn (AdmissionApplication $row) => [
                'id' => $row->id,
                'name' => $row->name,
                'class' => $row->schoolClass?->name,
                'status' => $row->status,
                'ref' => $row->ref_no,
                'created_at' => $row->created_at?->toIso8601String(),
            ])
            ->all();
    }

    /** @return list<array<string, mixed>> */
    private function recentPayments(): array
    {
        return Payment::query()
            ->with(['invoice.student:id,name', 'invoice:id,student_id'])
            ->latest('paid_on')
            ->latest('id')
            ->limit(6)
            ->get()
            ->map(fn (Payment $row) => [
                'id' => $row->id,
                'name' => $row->invoice?->student?->name ?? '—',
                'amount' => $row->amount,
                'method' => $row->method,
                'paid_on' => $row->paid_on?->toDateString(),
            ])
            ->all();
    }

    /** @return list<array<string, mixed>> */
    private function recentNotices(): array
    {
        return Notice::query()
            ->latest('published_on')
            ->latest('id')
            ->limit(6)
            ->get()
            ->map(fn (Notice $row) => [
                'id' => $row->id,
                'title' => $row->title,
                'published_on' => $row->published_on?->toDateString(),
                'pinned' => (bool) $row->is_pinned,
            ])
            ->all();
    }
}
