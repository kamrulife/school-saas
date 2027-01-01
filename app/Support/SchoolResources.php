<?php

namespace App\Support;

use App\Services\ExamFeeService;
use App\Models\AccountHead;
use App\Models\Book;
use App\Models\BookIssue;
use App\Models\Diary;
use App\Models\Exam;
use App\Models\ExamRoutine;
use App\Models\Employee;
use App\Models\FeeHead;
use App\Models\Grade;
use App\Models\Holiday;
use App\Models\Homework;
use App\Models\Hostel;
use App\Models\HostelAllocation;
use App\Models\LeaveRequest;
use App\Models\Notice;
use App\Models\NotificationNote;
use App\Models\QuestionPaper;
use App\Models\Routine;
use App\Models\SetupEntry;
use App\Models\StaffAttendance;
use App\Models\Subject;
use App\Models\TeacherSubject;
use App\Models\Transaction;
use App\Models\TransportAssignment;
use App\Models\TransportRoute;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Registry of the simple "list + add/edit form" screens. One generic controller and one generic Vue page
 * render all of them from these definitions.
 *
 * Field types: text, textarea, number, money, date, time, url, select, search (searchable select), checkbox.
 * Column types: text, money, date, time, badge (uses `options`), bool, lookup (uses `source`), number.
 */
class SchoolResources
{
    private const ADMIN = ['admin'];

    private const MONEY = ['admin', 'accountant'];

    private const TEACHING = ['admin', 'teacher'];

    private const OFFICE = ['admin', 'staff'];

    /** @param  array<string, string>  $pairs */
    private static function options(array $pairs): array
    {
        return collect($pairs)->map(fn ($label, $value) => ['value' => (string) $value, 'label' => $label])->values()->all();
    }

    private static function freeUsername(string $base, ?int $ignoreUserId = null): string
    {
        $base = strtolower(preg_replace('/[^a-z0-9._-]/i', '', $base) ?? '') ?: 'user';
        $username = $base;
        $n = 1;

        while (User::query()
            ->where('username', $username)
            ->when($ignoreUserId, fn ($q) => $q->where('id', '!=', $ignoreUserId))
            ->exists()) {
            $username = $base.'-'.(++$n);
        }

        return $username;
    }

    private static function days(): array
    {
        return self::options(['6' => 'Saturday', '0' => 'Sunday', '1' => 'Monday', '2' => 'Tuesday', '3' => 'Wednesday', '4' => 'Thursday', '5' => 'Friday']);
    }

    public static function get(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    /** Definitions this role may open, keyed by slug (used for the navigation). */
    public static function visibleTo(string $role): array
    {
        return collect(self::all())->filter(fn ($d) => in_array($role, $d['view'], true))->all();
    }

    public static function all(): array
    {
        $attendance = self::options(['present' => 'Present', 'absent' => 'Absent', 'late' => 'Late', 'leave' => 'On leave']);

        return [
            'fee-heads' => [
                'title' => 'Fee heads',
                'one' => 'fee head',
                'description' => 'Types of fees (tuition, exam, admission...). The default amount is used when invoices are generated.',
                'group' => 'Fees & Accounts',
                'model' => FeeHead::class,
                'view' => self::MONEY,
                'manage' => self::MONEY,
                'search' => ['name'],
                'order' => [['name', 'asc']],
                'columns' => [
                    ['key' => 'name', 'label' => 'Name', 'primary' => true],
                    ['key' => 'amount', 'label' => 'Default amount', 'type' => 'money'],
                    ['key' => 'frequency', 'label' => 'Frequency', 'type' => 'badge', 'options' => self::options(['monthly' => 'Monthly', 'exam' => 'Exam', 'yearly' => 'Yearly', 'one_time' => 'One time', 'once' => 'One time', 'term' => 'Term'])],
                ],
                'fields' => [
                    ['key' => 'name', 'label' => 'Name', 'type' => 'text', 'rules' => 'required|string|max:80', 'unique' => true],
                    ['key' => 'amount', 'label' => 'Default amount', 'type' => 'money', 'rules' => 'required|numeric|min:0|max:99999999', 'default' => 0],
                    ['key' => 'frequency', 'label' => 'Frequency', 'type' => 'select', 'rules' => 'required|in:monthly,exam,yearly,one_time,once,term', 'default' => 'monthly', 'options' => self::options(['monthly' => 'Monthly', 'exam' => 'Exam', 'yearly' => 'Yearly', 'one_time' => 'One time', 'term' => 'Term'])],
                ],
            ],

            'transactions' => [
                'title' => 'Income & expenses',
                'one' => 'transaction',
                'description' => 'Record other income and every expense. Fee payments are added to the accounts automatically.',
                'group' => 'Fees & Accounts',
                'model' => Transaction::class,
                'view' => self::MONEY,
                'manage' => self::MONEY,
                'search' => ['category', 'note'],
                'order' => [['date', 'desc'], ['id', 'desc']],
                'created_by' => true,
                'links' => [['label' => 'Accounts summary', 'href' => '/accounts']],
                'stats' => function () {
                    $month = Transaction::whereBetween('date', [date('Y-m-01'), date('Y-m-t')]);
                    $income = (float) (clone $month)->where('type', 'income')->sum('amount');
                    $expense = (float) (clone $month)->where('type', 'expense')->sum('amount');

                    return [
                        ['label' => 'Income this month', 'value' => $income, 'type' => 'money'],
                        ['label' => 'Expenses this month', 'value' => $expense, 'type' => 'money'],
                    ];
                },
                'filters' => [['key' => 'type', 'label' => 'All types', 'options' => self::options(['income' => 'Income', 'expense' => 'Expense'])]],
                'columns' => [
                    ['key' => 'date', 'label' => 'Date', 'type' => 'date'],
                    ['key' => 'category', 'label' => 'Category', 'primary' => true],
                    ['key' => 'type', 'label' => 'Type', 'type' => 'badge', 'options' => self::options(['income' => 'Income', 'expense' => 'Expense'])],
                    ['key' => 'amount', 'label' => 'Amount', 'type' => 'money'],
                    ['key' => 'note', 'label' => 'Note'],
                ],
                'fields' => [
                    ['key' => 'type', 'label' => 'Type', 'type' => 'select', 'rules' => 'required|in:income,expense', 'default' => 'expense', 'options' => self::options(['income' => 'Income', 'expense' => 'Expense'])],
                    ['key' => 'category', 'label' => 'Category', 'type' => 'text', 'rules' => 'required|string|max:80', 'hint' => 'e.g. Electricity, Donation, Stationery'],
                    ['key' => 'amount', 'label' => 'Amount', 'type' => 'money', 'rules' => 'required|numeric|gt:0|max:99999999'],
                    ['key' => 'date', 'label' => 'Date', 'type' => 'date', 'rules' => 'required|date', 'default' => '@today'],
                    ['key' => 'note', 'label' => 'Note', 'type' => 'text', 'rules' => 'nullable|string|max:255', 'wide' => true],
                ],
            ],

            'exams' => [
                'title' => 'Exams',
                'one' => 'exam',
                'description' => 'Create exams, then enter marks and publish the results.',
                'group' => 'Examinations',
                'model' => Exam::class,
                'view' => self::TEACHING,
                'manage' => self::ADMIN,
                'search' => ['name'],
                'order' => [['id', 'desc']],
                'links' => [['label' => 'Grading scale', 'href' => '/r/grades']],
                'rowActions' => [
                    ['label' => 'Enter marks', 'href' => '/marks?exam_id={id}'],
                    ['label' => 'Results', 'href' => '/results?exam_id={id}'],
                ],
                'columns' => [
                    ['key' => 'name', 'label' => 'Exam', 'primary' => true],
                    ['key' => 'exam_kind', 'label' => 'Kind', 'type' => 'badge', 'options' => self::options(['school' => 'School', 'board' => 'Board', 'class_test' => 'Class test'])],
                    ['key' => 'academic_session_id', 'label' => 'Session', 'type' => 'lookup', 'source' => 'sessions'],
                    ['key' => 'school_class_id', 'label' => 'Class', 'type' => 'lookup', 'source' => 'classes', 'empty' => 'All classes'],
                    ['key' => 'starts_on', 'label' => 'Starts', 'type' => 'date'],
                    ['key' => 'full_marks', 'label' => 'Full marks', 'type' => 'number'],
                    ['key' => 'is_published', 'label' => 'Published', 'type' => 'bool'],
                ],
                'fields' => [
                    ['key' => 'name', 'label' => 'Exam name', 'type' => 'text', 'rules' => 'required|string|max:100', 'hint' => 'e.g. First Terminal, Half Yearly, Annual'],
                    ['key' => 'exam_kind', 'label' => 'Exam kind', 'type' => 'select', 'rules' => 'required|in:school,board,class_test', 'default' => 'school', 'options' => self::options(['school' => 'School exam', 'board' => 'Board exam', 'class_test' => 'Class test']), 'hint' => 'School and board exams add the class exam fee. Class tests and online exams are not charged.'],
                    ['key' => 'academic_session_id', 'label' => 'Session', 'type' => 'select', 'source' => 'sessions', 'rules' => 'required|exists:academic_sessions,id', 'default' => '@current'],
                    ['key' => 'school_class_id', 'label' => 'Class', 'type' => 'select', 'source' => 'classes', 'blank' => 'All classes', 'rules' => 'nullable|exists:school_classes,id'],
                    ['key' => 'starts_on', 'label' => 'Starts on', 'type' => 'date', 'rules' => 'nullable|date'],
                    ['key' => 'ends_on', 'label' => 'Ends on', 'type' => 'date', 'rules' => 'nullable|date|after_or_equal:starts_on'],
                    ['key' => 'full_marks', 'label' => 'Full marks (per subject)', 'type' => 'number', 'rules' => 'required|numeric|min:1|max:1000', 'default' => 100],
                    ['key' => 'pass_marks', 'label' => 'Pass marks (per subject)', 'type' => 'number', 'rules' => 'required|numeric|min:0|lte:full_marks', 'default' => 33],
                    ['key' => 'is_published', 'label' => 'Publish results to students and parents', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => false, 'wide' => true],
                    ['key' => 'is_public', 'label' => 'Publish on the public result page', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => false, 'wide' => true],
                    ['key' => 'is_model_test', 'label' => 'This is a model test', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => false, 'wide' => true],
                ],
                'afterSave' => function (Exam $exam, array $virtual, Request $request) {
                    $count = app(ExamFeeService::class)->charge($exam, $request->user()?->id);
                    if ($count < 1) {
                        return null;
                    }

                    return $count === 1 ? 'Exam fee added for 1 student.' : "Exam fee added for {$count} students.";
                },
                'beforeDelete' => fn (Exam $exam) => $exam->marks()->exists() ? 'This exam already has marks and cannot be deleted.' : null,
            ],

            'grades' => [
                'title' => 'Grading scale',
                'one' => 'grade',
                'description' => 'A student gets the highest grade whose minimum percentage they reach. GPA is the average grade point.',
                'group' => 'Examinations',
                'model' => Grade::class,
                'view' => self::TEACHING,
                'manage' => self::ADMIN,
                'order' => [['min_percent', 'desc']],
                'columns' => [
                    ['key' => 'name', 'label' => 'Grade', 'primary' => true],
                    ['key' => 'min_percent', 'label' => 'Min %', 'type' => 'number'],
                    ['key' => 'point', 'label' => 'Grade point', 'type' => 'number'],
                    ['key' => 'remark', 'label' => 'Remark'],
                ],
                'fields' => [
                    ['key' => 'name', 'label' => 'Grade', 'type' => 'text', 'rules' => 'required|string|max:10', 'unique' => true],
                    ['key' => 'min_percent', 'label' => 'Minimum percentage', 'type' => 'number', 'rules' => 'required|numeric|min:0|max:100'],
                    ['key' => 'point', 'label' => 'Grade point', 'type' => 'number', 'rules' => 'required|numeric|min:0|max:9.99', 'step' => '0.01'],
                    ['key' => 'remark', 'label' => 'Remark', 'type' => 'text', 'rules' => 'nullable|string|max:50'],
                ],
            ],

            'notices' => [
                'title' => 'Notice board',
                'one' => 'notice',
                'description' => 'Announcements shown to staff, students and parents.',
                'group' => 'Communication',
                'model' => Notice::class,
                'view' => ['admin', 'teacher', 'accountant', 'staff'],
                'manage' => self::ADMIN,
                'search' => ['title', 'body'],
                'order' => [['is_pinned', 'desc'], ['published_on', 'desc'], ['id', 'desc']],
                'created_by' => true,
                'columns' => [
                    ['key' => 'title', 'label' => 'Title', 'primary' => true],
                    ['key' => 'audience', 'label' => 'For', 'type' => 'badge', 'options' => self::options(['all' => 'Everyone', 'staff' => 'Staff', 'students' => 'Students', 'parents' => 'Parents'])],
                    ['key' => 'published_on', 'label' => 'Date', 'type' => 'date'],
                    ['key' => 'is_pinned', 'label' => 'Pinned', 'type' => 'bool'],
                ],
                'fields' => [
                    ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'rules' => 'required|string|max:160', 'wide' => true],
                    ['key' => 'body', 'label' => 'Message', 'type' => 'textarea', 'rules' => 'required|string|max:5000', 'wide' => true],
                    ['key' => 'audience', 'label' => 'Show to', 'type' => 'select', 'rules' => 'required|in:all,staff,students,parents', 'default' => 'all', 'options' => self::options(['all' => 'Everyone', 'staff' => 'Staff', 'students' => 'Students', 'parents' => 'Parents'])],
                    ['key' => 'published_on', 'label' => 'Date', 'type' => 'date', 'rules' => 'required|date', 'default' => '@today'],
                    ['key' => 'is_pinned', 'label' => 'Pin to the top', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => false, 'wide' => true],
                    ['key' => 'school_class_id', 'label' => 'Class only (optional)', 'type' => 'select', 'source' => 'classes', 'blank' => 'All classes', 'rules' => 'nullable|exists:school_classes,id'],
                    ['key' => 'category', 'label' => 'Website category', 'type' => 'text', 'rules' => 'nullable|string|max:120', 'hint' => 'e.g. Admission, Exam, Holiday'],
                    ['key' => 'attachment', 'label' => 'Attachment (PDF / image)', 'type' => 'file', 'accept' => '.pdf,.doc,.docx,.xls,.xlsx,image/*', 'rules' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png,webp|max:10240'],
                    ['key' => 'is_public', 'label' => 'Show on the public website', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => true, 'wide' => true],
                ],
            ],

            'homework' => [
                'title' => 'Assignments',
                'one' => 'assignment',
                'description' => 'Class assignments / homework. Students see them under Assignments in the portal.',
                'group' => 'Academics',
                'model' => Homework::class,
                'view' => self::TEACHING,
                'manage' => self::TEACHING,
                'search' => ['title', 'description'],
                'order' => [['due_on', 'desc'], ['id', 'desc']],
                'created_by' => true,
                'filters' => [['key' => 'school_class_id', 'label' => 'All classes', 'source' => 'classes']],
                'columns' => [
                    ['key' => 'title', 'label' => 'Title', 'primary' => true],
                    ['key' => 'school_class_id', 'label' => 'Class', 'type' => 'lookup', 'source' => 'classes'],
                    ['key' => 'section_id', 'label' => 'Section', 'type' => 'lookup', 'source' => 'sections', 'empty' => 'All'],
                    ['key' => 'subject_id', 'label' => 'Subject', 'type' => 'lookup', 'source' => 'subjects'],
                    ['key' => 'due_on', 'label' => 'Due', 'type' => 'date'],
                ],
                'fields' => [
                    ['key' => 'school_class_id', 'label' => 'Class', 'type' => 'select', 'source' => 'classes', 'rules' => 'required|exists:school_classes,id'],
                    ['key' => 'section_id', 'label' => 'Section', 'type' => 'select', 'source' => 'sections', 'dependsOn' => 'school_class_id', 'blank' => 'All sections', 'rules' => 'nullable|exists:sections,id'],
                    ['key' => 'subject_id', 'label' => 'Subject', 'type' => 'select', 'source' => 'subjects', 'dependsOn' => 'school_class_id', 'rules' => 'required|exists:subjects,id'],
                    ['key' => 'due_on', 'label' => 'Due on', 'type' => 'date', 'rules' => 'required|date'],
                    ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'rules' => 'required|string|max:160', 'wide' => true],
                    ['key' => 'description', 'label' => 'Details', 'type' => 'textarea', 'rules' => 'nullable|string|max:5000', 'wide' => true],
                ],
            ],

            'routines' => [
                'title' => 'Class routine',
                'one' => 'period',
                'description' => 'Weekly timetable. Add a meeting link to turn a period into a live class.',
                'group' => 'Academics',
                'model' => Routine::class,
                'view' => self::TEACHING,
                'manage' => self::ADMIN,
                'order' => [['school_class_id', 'asc'], ['day', 'asc'], ['starts_at', 'asc']],
                'links' => [['label' => 'Weekly view', 'href' => '/timetable']],
                'filters' => [
                    ['key' => 'school_class_id', 'label' => 'All classes', 'source' => 'classes'],
                    ['key' => 'day', 'label' => 'Any day', 'options' => self::days()],
                ],
                'columns' => [
                    ['key' => 'day', 'label' => 'Day', 'type' => 'badge', 'options' => self::days()],
                    ['key' => 'starts_at', 'label' => 'From', 'type' => 'time'],
                    ['key' => 'ends_at', 'label' => 'To', 'type' => 'time'],
                    ['key' => 'school_class_id', 'label' => 'Class', 'type' => 'lookup', 'source' => 'classes', 'primary' => true],
                    ['key' => 'section_id', 'label' => 'Section', 'type' => 'lookup', 'source' => 'sections', 'empty' => 'All'],
                    ['key' => 'subject_id', 'label' => 'Subject', 'type' => 'lookup', 'source' => 'subjects'],
                    ['key' => 'employee_id', 'label' => 'Teacher', 'type' => 'lookup', 'source' => 'employees', 'empty' => '-'],
                    ['key' => 'room', 'label' => 'Room'],
                ],
                'fields' => [
                    ['key' => 'school_class_id', 'label' => 'Class', 'type' => 'select', 'source' => 'classes', 'rules' => 'required|exists:school_classes,id'],
                    ['key' => 'section_id', 'label' => 'Section', 'type' => 'select', 'source' => 'sections', 'dependsOn' => 'school_class_id', 'blank' => 'All sections', 'rules' => 'nullable|exists:sections,id'],
                    ['key' => 'subject_id', 'label' => 'Subject', 'type' => 'select', 'source' => 'subjects', 'dependsOn' => 'school_class_id', 'rules' => 'required|exists:subjects,id'],
                    ['key' => 'employee_id', 'label' => 'Teacher', 'type' => 'select', 'source' => 'employees', 'blank' => 'Not assigned', 'rules' => 'nullable|exists:employees,id'],
                    ['key' => 'day', 'label' => 'Day', 'type' => 'select', 'options' => self::days(), 'rules' => 'required|integer|between:0,6', 'default' => '6'],
                    ['key' => 'room', 'label' => 'Room', 'type' => 'text', 'rules' => 'nullable|string|max:30'],
                    ['key' => 'starts_at', 'label' => 'Starts', 'type' => 'time', 'rules' => 'required|date_format:H:i'],
                    ['key' => 'ends_at', 'label' => 'Ends', 'type' => 'time', 'rules' => 'required|date_format:H:i|after:starts_at'],
                    ['key' => 'meeting_url', 'label' => 'Live class link (optional)', 'type' => 'url', 'rules' => 'nullable|url|max:255', 'wide' => true],
                ],
            ],

            'employees' => [
                'title' => 'Employees',
                'one' => 'employee',
                'description' => 'Teachers and other staff: profile, joining date, salary and panel login.',
                'group' => 'HR & Payroll',
                'model' => Employee::class,
                'view' => self::ADMIN,
                'manage' => self::ADMIN,
                'with' => ['user'],
                'search' => ['name', 'designation', 'phone', 'department', 'zk_user_id', 'email'],
                'order' => [['name', 'asc']],
                'links' => [
                    ['label' => 'Payroll', 'href' => '/payroll'],
                    ['label' => 'All logins', 'href' => '/staff'],
                ],
                'filters' => [['key' => 'status', 'label' => 'Any status', 'options' => self::options(['active' => 'Active', 'inactive' => 'Inactive'])]],
                'columns' => [
                    ['key' => 'name', 'label' => 'Name', 'primary' => true],
                    ['key' => 'designation', 'label' => 'Designation'],
                    ['key' => 'department', 'label' => 'Department'],
                    ['key' => 'login_label', 'label' => 'Panel login'],
                    ['key' => 'zk_user_id', 'label' => 'ZK PIN'],
                    ['key' => 'phone', 'label' => 'Phone'],
                    ['key' => 'basic_salary', 'label' => 'Basic salary', 'type' => 'money'],
                    ['key' => 'status', 'label' => 'Status', 'type' => 'badge', 'options' => self::options(['active' => 'Active', 'inactive' => 'Inactive'])],
                    ['key' => 'photo', 'label' => 'Photo', 'type' => 'image'],
                ],
                'computed' => function (Employee $e) {
                    $user = $e->user;
                    $loginId = $user?->username ?: $user?->email;

                    return [
                        'create_login' => (bool) $e->user_id,
                        'login_role' => $user?->role ?: (($e->web_group ?? '') === 'staff' ? User::ROLE_STAFF : User::ROLE_TEACHER),
                        'login_username' => $user?->username ?: '',
                        'login_label' => $user
                            ? ($loginId.' · '.ucfirst($user->role))
                            : 'No login',
                        'login_password_hint' => $user?->portal_password
                            ? 'Saved password: '.$user->portal_password
                            : ($user ? 'Password was changed by the user (not shown).' : null),
                    ];
                },
                'fields' => [
                    ['key' => 'name', 'label' => 'Full name', 'type' => 'text', 'rules' => 'required|string|max:120'],
                    ['key' => 'designation', 'label' => 'Designation', 'type' => 'text', 'rules' => 'required|string|max:80', 'hint' => 'e.g. Assistant Teacher, Clerk'],
                    ['key' => 'department', 'label' => 'Department', 'type' => 'text', 'rules' => 'nullable|string|max:80'],
                    ['key' => 'zk_user_id', 'label' => 'ZKTeco PIN', 'type' => 'text', 'rules' => 'nullable|string|max:40', 'unique' => true, 'hint' => 'Biometric device user ID / PIN'],
                    ['key' => 'phone', 'label' => 'Phone', 'type' => 'text', 'rules' => 'nullable|string|max:20'],
                    ['key' => 'email', 'label' => 'Email', 'type' => 'text', 'rules' => 'nullable|email|max:255', 'hint' => 'Required if you create panel login.'],
                    ['key' => 'joined_on', 'label' => 'Joined on', 'type' => 'date', 'rules' => 'nullable|date'],
                    ['key' => 'basic_salary', 'label' => 'Basic salary', 'type' => 'money', 'rules' => 'required|numeric|min:0|max:99999999', 'default' => 0],
                    ['key' => 'status', 'label' => 'Status', 'type' => 'select', 'rules' => 'required|in:active,inactive', 'default' => 'active', 'options' => self::options(['active' => 'Active', 'inactive' => 'Inactive'])],
                    ['key' => 'address', 'label' => 'Address', 'type' => 'text', 'rules' => 'nullable|string|max:255', 'wide' => true],
                    ['key' => 'photo', 'label' => 'Photo', 'type' => 'image', 'rules' => 'nullable|image|max:5120'],
                    ['key' => 'web_group', 'label' => 'Show on website as', 'type' => 'select', 'rules' => 'required|in:teacher,staff,hidden', 'default' => 'teacher', 'options' => self::options(['teacher' => 'Teacher', 'staff' => 'Staff', 'hidden' => 'Do not show'])],
                    ['key' => 'web_position', 'label' => 'Website order', 'type' => 'number', 'rules' => 'required|integer|min:0|max:9999', 'default' => 0, 'hint' => 'Smaller numbers are shown first.'],
                    ['key' => 'qualification', 'label' => 'Qualification', 'type' => 'text', 'rules' => 'nullable|string|max:255'],
                    ['key' => 'bio', 'label' => 'About (website profile)', 'type' => 'textarea', 'rules' => 'nullable|string|max:5000', 'wide' => true],
                    ['key' => 'create_login', 'label' => 'Create panel login', 'type' => 'checkbox', 'virtual' => true, 'rules' => 'sometimes|boolean', 'default' => false, 'wide' => true, 'hint' => 'Tick to give /admin access. Sign in with user ID (or email) + password.'],
                    ['key' => 'login_username', 'label' => 'Login user ID', 'type' => 'text', 'virtual' => true, 'rules' => 'nullable|string|max:60', 'hint' => 'Short ID for login (e.g. karim). Leave blank to auto-make from email.'],
                    ['key' => 'login_role', 'label' => 'Login role', 'type' => 'select', 'virtual' => true, 'rules' => 'nullable|in:teacher,accountant,staff', 'default' => 'teacher', 'options' => self::options(['teacher' => 'Teacher', 'accountant' => 'Accountant', 'staff' => 'Staff'])],
                    ['key' => 'login_password', 'label' => 'Login password', 'type' => 'password', 'virtual' => true, 'rules' => 'nullable|string', 'hint' => 'Required for a new login. Leave blank when editing to keep the current password.'],
                    ['key' => 'login_password_confirmation', 'label' => 'Confirm password', 'type' => 'password', 'virtual' => true, 'rules' => 'nullable|string'],
                ],
                'extraRules' => function (Request $request, ?int $id) {
                    if (! $request->boolean('create_login')) {
                        return [];
                    }

                    $rules = [
                        'login_role' => ['required', Rule::in([User::ROLE_TEACHER, User::ROLE_ACCOUNTANT, User::ROLE_STAFF])],
                        'login_username' => ['nullable', 'string', 'max:60', 'regex:/^[A-Za-z0-9._-]+$/'],
                    ];

                    if ($request->filled('login_password')) {
                        $rules['login_password'] = ['required', 'confirmed', Password::defaults()];
                    }

                    return $rules;
                },
                'check' => function (array $data, ?Employee $record) {
                    if (! filter_var($data['create_login'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                        return null;
                    }

                    $errors = [];
                    $email = strtolower(trim((string) ($data['email'] ?? '')));

                    if ($email === '') {
                        $errors['email'] = 'Email is required to create panel login.';
                    }

                    $creating = ! $record?->user_id;

                    if ($creating && blank($data['login_password'] ?? null)) {
                        $errors['login_password'] = 'Set a password for the new login.';
                    }

                    if ($email !== '') {
                        $taken = User::query()
                            ->where('email', $email)
                            ->when($record?->user_id, fn ($q) => $q->where('id', '!=', $record->user_id))
                            ->exists();

                        if ($taken) {
                            $errors['email'] = 'This email already has a login account.';
                        }
                    }

                    $username = trim((string) ($data['login_username'] ?? ''));
                    if ($username === '' && $email !== '') {
                        $username = Str::before($email, '@');
                    }
                    $username = strtolower(preg_replace('/[^a-z0-9._-]/i', '', $username) ?? '');

                    if ($username !== '') {
                        $userTaken = User::query()
                            ->where('username', $username)
                            ->when($record?->user_id, fn ($q) => $q->where('id', '!=', $record->user_id))
                            ->exists();

                        if ($userTaken) {
                            $errors['login_username'] = 'This user ID is already taken.';
                        }
                    }

                    return $errors ?: null;
                },
                'afterSave' => function (Employee $employee, array $virtual, Request $request) {
                    if (! filter_var($virtual['create_login'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                        return null;
                    }

                    $email = strtolower(trim((string) $employee->email));
                    $role = (string) ($virtual['login_role'] ?: User::ROLE_TEACHER);
                    $password = (string) ($virtual['login_password'] ?? '');
                    $username = trim((string) ($virtual['login_username'] ?? ''));
                    if ($username === '') {
                        $username = Str::before($email, '@');
                    }
                    $username = strtolower(preg_replace('/[^a-z0-9._-]/i', '', $username) ?? '');
                    $username = self::freeUsername($username, $employee->user_id);

                    if ($employee->user_id) {
                        $user = User::query()->find($employee->user_id);

                        if (! $user) {
                            $employee->forceFill(['user_id' => null])->save();
                        } else {
                            $payload = [
                                'name' => $employee->name,
                                'email' => $email,
                                'username' => $username,
                                'role' => $role,
                            ];

                            if ($password !== '') {
                                $payload['password'] = $password;
                                $payload['portal_password'] = $password;
                            }

                            $user->update($payload);

                            return 'Employee updated. Login at /admin — user ID: '.$username.' · email: '.$email;
                        }
                    }

                    $user = User::create([
                        'name' => $employee->name,
                        'email' => $email,
                        'username' => $username,
                        'role' => $role,
                        'password' => $password,
                        'portal_password' => $password,
                    ]);

                    $employee->forceFill(['user_id' => $user->id])->save();

                    return 'Employee saved. Login at /admin — user ID: '.$username.' · password: '.$password;
                },
                'beforeDelete' => fn (Employee $e) => $e->exists && \App\Models\Payroll::where('employee_id', $e->id)->exists()
                    ? 'This employee has payroll records. Mark them as inactive instead.' : null,
            ],

            'leaves' => [
                'title' => 'Leave requests',
                'one' => 'leave request',
                'description' => 'Staff leave applications and their approval.',
                'group' => 'HR & Payroll',
                'model' => LeaveRequest::class,
                'view' => self::ADMIN,
                'manage' => self::ADMIN,
                'order' => [['id', 'desc']],
                'filters' => [['key' => 'status', 'label' => 'Any status', 'options' => self::options(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'])]],
                'columns' => [
                    ['key' => 'employee_id', 'label' => 'Employee', 'type' => 'lookup', 'source' => 'employees', 'primary' => true],
                    ['key' => 'type', 'label' => 'Type', 'type' => 'badge', 'options' => self::options(['casual' => 'Casual', 'sick' => 'Sick', 'annual' => 'Annual', 'unpaid' => 'Unpaid', 'other' => 'Other'])],
                    ['key' => 'from_date', 'label' => 'From', 'type' => 'date'],
                    ['key' => 'to_date', 'label' => 'To', 'type' => 'date'],
                    ['key' => 'status', 'label' => 'Status', 'type' => 'badge', 'options' => self::options(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'])],
                ],
                'fields' => [
                    ['key' => 'employee_id', 'label' => 'Employee', 'type' => 'search', 'source' => 'employees', 'rules' => 'required|exists:employees,id', 'wide' => true],
                    ['key' => 'type', 'label' => 'Leave type', 'type' => 'select', 'rules' => 'required|in:casual,sick,annual,unpaid,other', 'default' => 'casual', 'options' => self::options(['casual' => 'Casual', 'sick' => 'Sick', 'annual' => 'Annual', 'unpaid' => 'Unpaid', 'other' => 'Other'])],
                    ['key' => 'status', 'label' => 'Status', 'type' => 'select', 'rules' => 'required|in:pending,approved,rejected', 'default' => 'pending', 'options' => self::options(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'])],
                    ['key' => 'from_date', 'label' => 'From', 'type' => 'date', 'rules' => 'required|date', 'default' => '@today'],
                    ['key' => 'to_date', 'label' => 'To', 'type' => 'date', 'rules' => 'required|date|after_or_equal:from_date', 'default' => '@today'],
                    ['key' => 'reason', 'label' => 'Reason', 'type' => 'text', 'rules' => 'nullable|string|max:255', 'wide' => true],
                ],
            ],

            'staff-attendance' => [
                'title' => 'Staff attendance',
                'one' => 'attendance record',
                'description' => 'Daily attendance of teachers and staff.',
                'group' => 'HR & Payroll',
                'model' => StaffAttendance::class,
                'view' => self::ADMIN,
                'manage' => self::ADMIN,
                'order' => [['date', 'desc'], ['id', 'desc']],
                'filters' => [
                    ['key' => 'date', 'label' => 'Date', 'type' => 'date'],
                    ['key' => 'status', 'label' => 'Any status', 'options' => $attendance],
                ],
                'columns' => [
                    ['key' => 'date', 'label' => 'Date', 'type' => 'date'],
                    ['key' => 'employee_id', 'label' => 'Employee', 'type' => 'lookup', 'source' => 'employees', 'primary' => true],
                    ['key' => 'status', 'label' => 'Status', 'type' => 'badge', 'options' => $attendance],
                    ['key' => 'in_time', 'label' => 'In', 'type' => 'time'],
                    ['key' => 'out_time', 'label' => 'Out', 'type' => 'time'],
                ],
                'fields' => [
                    ['key' => 'employee_id', 'label' => 'Employee', 'type' => 'search', 'source' => 'employees', 'rules' => 'required|exists:employees,id', 'wide' => true],
                    ['key' => 'date', 'label' => 'Date', 'type' => 'date', 'rules' => 'required|date', 'default' => '@today'],
                    ['key' => 'status', 'label' => 'Status', 'type' => 'select', 'rules' => 'required|in:present,absent,late,leave', 'default' => 'present', 'options' => $attendance],
                    ['key' => 'in_time', 'label' => 'In time', 'type' => 'time', 'rules' => 'nullable|date_format:H:i'],
                    ['key' => 'out_time', 'label' => 'Out time', 'type' => 'time', 'rules' => 'nullable|date_format:H:i'],
                    ['key' => 'note', 'label' => 'Note', 'type' => 'text', 'rules' => 'nullable|string|max:255', 'wide' => true],
                ],
                'extraRules' => fn ($request, $id) => [
                    'date' => [Rule::unique('staff_attendances', 'date')->where('employee_id', $request->input('employee_id'))->ignore($id)],
                ],
            ],

            'books' => [
                'title' => 'Library books',
                'one' => 'book',
                'description' => 'The library catalogue.',
                'group' => 'Library, Transport & Hostel',
                'model' => Book::class,
                'view' => self::OFFICE,
                'manage' => self::OFFICE,
                'search' => ['title', 'author', 'isbn', 'category'],
                'order' => [['title', 'asc']],
                'links' => [
                    ['label' => 'Library panel', 'href' => '/library'],
                    ['label' => 'Issue & return', 'href' => '/library/issues'],
                ],
                'columns' => [
                    ['key' => 'title', 'label' => 'Title', 'primary' => true],
                    ['key' => 'author', 'label' => 'Author'],
                    ['key' => 'category', 'label' => 'Category'],
                    ['key' => 'shelf', 'label' => 'Shelf'],
                    ['key' => 'copies', 'label' => 'Copies', 'type' => 'number'],
                    ['key' => 'available', 'label' => 'Available', 'type' => 'number'],
                ],
                'computed' => fn (Book $b) => ['available' => max(0, $b->copies - $b->issues()->whereNull('returned_on')->count())],
                'fields' => [
                    ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'rules' => 'required|string|max:160', 'wide' => true],
                    ['key' => 'author', 'label' => 'Author', 'type' => 'text', 'rules' => 'nullable|string|max:120'],
                    ['key' => 'isbn', 'label' => 'ISBN', 'type' => 'text', 'rules' => 'nullable|string|max:30'],
                    ['key' => 'category', 'label' => 'Category', 'type' => 'text', 'rules' => 'nullable|string|max:60'],
                    ['key' => 'shelf', 'label' => 'Shelf', 'type' => 'text', 'rules' => 'nullable|string|max:30'],
                    ['key' => 'copies', 'label' => 'Copies', 'type' => 'number', 'rules' => 'required|integer|min:1|max:10000', 'default' => 1],
                ],
            ],

            'book-issues' => [
                'title' => 'Book issue & return',
                'one' => 'book issue',
                'description' => 'Lend books to students. Set the return date when a book comes back.',
                'group' => 'Library, Transport & Hostel',
                'model' => BookIssue::class,
                'view' => self::OFFICE,
                'manage' => self::OFFICE,
                'order' => [['id', 'desc']],
                'filters' => [['key' => 'returned', 'label' => 'All', 'options' => self::options(['no' => 'Not returned', 'yes' => 'Returned']), 'virtual' => true]],
                'filterQuery' => function ($query, array $filters) {
                    if (($filters['returned'] ?? '') === 'no') {
                        $query->whereNull('returned_on');
                    } elseif (($filters['returned'] ?? '') === 'yes') {
                        $query->whereNotNull('returned_on');
                    }
                },
                'columns' => [
                    ['key' => 'book_id', 'label' => 'Book', 'type' => 'lookup', 'source' => 'books', 'primary' => true],
                    ['key' => 'student_id', 'label' => 'Student', 'type' => 'lookup', 'source' => 'students'],
                    ['key' => 'issued_on', 'label' => 'Issued', 'type' => 'date'],
                    ['key' => 'due_on', 'label' => 'Due', 'type' => 'date'],
                    ['key' => 'returned_on', 'label' => 'Returned', 'type' => 'date', 'empty' => 'Not yet'],
                    ['key' => 'fine', 'label' => 'Fine', 'type' => 'money'],
                ],
                'fields' => [
                    ['key' => 'book_id', 'label' => 'Book', 'type' => 'search', 'source' => 'books', 'rules' => 'required|exists:books,id', 'wide' => true],
                    ['key' => 'student_id', 'label' => 'Student', 'type' => 'search', 'source' => 'students', 'rules' => 'required|exists:students,id', 'wide' => true],
                    ['key' => 'issued_on', 'label' => 'Issued on', 'type' => 'date', 'rules' => 'required|date', 'default' => '@today'],
                    ['key' => 'due_on', 'label' => 'Due on', 'type' => 'date', 'rules' => 'required|date|after_or_equal:issued_on', 'default' => '@plus14'],
                    ['key' => 'returned_on', 'label' => 'Returned on', 'type' => 'date', 'rules' => 'nullable|date|after_or_equal:issued_on'],
                    ['key' => 'fine', 'label' => 'Late fine', 'type' => 'money', 'rules' => 'nullable|numeric|min:0|max:100000', 'default' => 0],
                ],
                'check' => function (array $data, ?BookIssue $record) {
                    $book = Book::find($data['book_id'] ?? null);

                    if (! $book || ($data['returned_on'] ?? null)) {
                        return [];
                    }

                    $out = BookIssue::where('book_id', $book->id)->whereNull('returned_on')
                        ->when($record, fn ($q) => $q->where('id', '!=', $record->id))->count();

                    return $out >= $book->copies ? ['book_id' => 'All copies of this book are already issued.'] : [];
                },
            ],

            'transport-routes' => [
                'title' => 'Transport routes',
                'one' => 'route',
                'description' => 'Vehicles, drivers and fares.',
                'group' => 'Library, Transport & Hostel',
                'model' => TransportRoute::class,
                'view' => self::OFFICE,
                'manage' => self::OFFICE,
                'search' => ['name', 'vehicle_no', 'driver_name'],
                'order' => [['name', 'asc']],
                'links' => [['label' => 'Student allocation', 'href' => '/r/transport-assignments']],
                'columns' => [
                    ['key' => 'name', 'label' => 'Route', 'primary' => true],
                    ['key' => 'vehicle_no', 'label' => 'Vehicle'],
                    ['key' => 'driver_name', 'label' => 'Driver'],
                    ['key' => 'driver_phone', 'label' => 'Driver phone'],
                    ['key' => 'fare', 'label' => 'Monthly fare', 'type' => 'money'],
                ],
                'fields' => [
                    ['key' => 'name', 'label' => 'Route name', 'type' => 'text', 'rules' => 'required|string|max:100', 'wide' => true],
                    ['key' => 'vehicle_no', 'label' => 'Vehicle number', 'type' => 'text', 'rules' => 'nullable|string|max:30'],
                    ['key' => 'fare', 'label' => 'Monthly fare', 'type' => 'money', 'rules' => 'required|numeric|min:0|max:1000000', 'default' => 0],
                    ['key' => 'driver_name', 'label' => 'Driver name', 'type' => 'text', 'rules' => 'nullable|string|max:100'],
                    ['key' => 'driver_phone', 'label' => 'Driver phone', 'type' => 'text', 'rules' => 'nullable|string|max:20'],
                ],
            ],

            'transport-assignments' => [
                'title' => 'Transport allocation',
                'one' => 'allocation',
                'description' => 'Which student rides which route.',
                'group' => 'Library, Transport & Hostel',
                'model' => TransportAssignment::class,
                'view' => self::OFFICE,
                'manage' => self::OFFICE,
                'order' => [['id', 'desc']],
                'filters' => [['key' => 'transport_route_id', 'label' => 'All routes', 'source' => 'routes']],
                'columns' => [
                    ['key' => 'student_id', 'label' => 'Student', 'type' => 'lookup', 'source' => 'students', 'primary' => true],
                    ['key' => 'transport_route_id', 'label' => 'Route', 'type' => 'lookup', 'source' => 'routes'],
                    ['key' => 'pickup_point', 'label' => 'Pickup point'],
                ],
                'fields' => [
                    ['key' => 'student_id', 'label' => 'Student', 'type' => 'search', 'source' => 'students', 'rules' => 'required|exists:students,id', 'unique' => true, 'wide' => true],
                    ['key' => 'transport_route_id', 'label' => 'Route', 'type' => 'select', 'source' => 'routes', 'rules' => 'required|exists:transport_routes,id'],
                    ['key' => 'pickup_point', 'label' => 'Pickup point', 'type' => 'text', 'rules' => 'nullable|string|max:100'],
                ],
            ],

            'hostels' => [
                'title' => 'Hostels',
                'one' => 'hostel',
                'description' => 'Hostel buildings and capacity.',
                'group' => 'Library, Transport & Hostel',
                'model' => Hostel::class,
                'view' => self::OFFICE,
                'manage' => self::OFFICE,
                'search' => ['name', 'warden'],
                'order' => [['name', 'asc']],
                'links' => [['label' => 'Student allocation', 'href' => '/r/hostel-allocations']],
                'columns' => [
                    ['key' => 'name', 'label' => 'Hostel', 'primary' => true],
                    ['key' => 'type', 'label' => 'For', 'type' => 'badge', 'options' => self::options(['boys' => 'Boys', 'girls' => 'Girls'])],
                    ['key' => 'warden', 'label' => 'Warden'],
                    ['key' => 'capacity', 'label' => 'Capacity', 'type' => 'number'],
                    ['key' => 'occupied', 'label' => 'Occupied', 'type' => 'number'],
                ],
                'computed' => fn (Hostel $h) => ['occupied' => HostelAllocation::where('hostel_id', $h->id)->count()],
                'fields' => [
                    ['key' => 'name', 'label' => 'Hostel name', 'type' => 'text', 'rules' => 'required|string|max:100', 'wide' => true],
                    ['key' => 'type', 'label' => 'For', 'type' => 'select', 'rules' => 'required|in:boys,girls', 'default' => 'boys', 'options' => self::options(['boys' => 'Boys', 'girls' => 'Girls'])],
                    ['key' => 'capacity', 'label' => 'Capacity', 'type' => 'number', 'rules' => 'required|integer|min:0|max:100000', 'default' => 0],
                    ['key' => 'warden', 'label' => 'Warden', 'type' => 'text', 'rules' => 'nullable|string|max:100', 'wide' => true],
                ],
            ],

            'hostel-allocations' => [
                'title' => 'Hostel allocation',
                'one' => 'allocation',
                'description' => 'Which student lives in which hostel room.',
                'group' => 'Library, Transport & Hostel',
                'model' => HostelAllocation::class,
                'view' => self::OFFICE,
                'manage' => self::OFFICE,
                'order' => [['id', 'desc']],
                'filters' => [['key' => 'hostel_id', 'label' => 'All hostels', 'source' => 'hostels']],
                'columns' => [
                    ['key' => 'student_id', 'label' => 'Student', 'type' => 'lookup', 'source' => 'students', 'primary' => true],
                    ['key' => 'hostel_id', 'label' => 'Hostel', 'type' => 'lookup', 'source' => 'hostels'],
                    ['key' => 'room_no', 'label' => 'Room'],
                    ['key' => 'monthly_fee', 'label' => 'Monthly fee', 'type' => 'money'],
                ],
                'fields' => [
                    ['key' => 'student_id', 'label' => 'Student', 'type' => 'search', 'source' => 'students', 'rules' => 'required|exists:students,id', 'unique' => true, 'wide' => true],
                    ['key' => 'hostel_id', 'label' => 'Hostel', 'type' => 'select', 'source' => 'hostels', 'rules' => 'required|exists:hostels,id'],
                    ['key' => 'room_no', 'label' => 'Room', 'type' => 'text', 'rules' => 'nullable|string|max:20'],
                    ['key' => 'monthly_fee', 'label' => 'Monthly fee', 'type' => 'money', 'rules' => 'required|numeric|min:0|max:1000000', 'default' => 0],
                    ['key' => 'joined_on', 'label' => 'Joined on', 'type' => 'date', 'rules' => 'nullable|date', 'default' => '@today'],
                ],
            ],

            'holidays' => [
                'title' => 'Holidays',
                'one' => 'holiday',
                'description' => 'School holidays used on calendars and attendance.',
                'group' => 'Office',
                'model' => Holiday::class,
                'view' => self::OFFICE,
                'manage' => self::ADMIN,
                'search' => ['title'],
                'order' => [['date', 'desc']],
                'columns' => [
                    ['key' => 'title', 'label' => 'Holiday', 'primary' => true],
                    ['key' => 'date', 'label' => 'Date', 'type' => 'date'],
                    ['key' => 'note', 'label' => 'Note'],
                ],
                'fields' => [
                    ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'rules' => 'required|string|max:160', 'wide' => true],
                    ['key' => 'date', 'label' => 'Date', 'type' => 'date', 'rules' => 'required|date', 'default' => '@today'],
                    ['key' => 'note', 'label' => 'Note', 'type' => 'text', 'rules' => 'nullable|string|max:255', 'wide' => true],
                ],
            ],

            'exam-routines' => [
                'title' => 'Exam routine',
                'one' => 'slot',
                'description' => 'Subject-wise exam dates, times and rooms.',
                'group' => 'Examinations',
                'model' => ExamRoutine::class,
                'view' => self::TEACHING,
                'manage' => self::TEACHING,
                'order' => [['exam_date', 'asc'], ['starts_at', 'asc']],
                'filters' => [['key' => 'exam_id', 'label' => 'All exams', 'source' => 'exams']],
                'columns' => [
                    ['key' => 'exam_id', 'label' => 'Exam', 'type' => 'lookup', 'source' => 'exams', 'primary' => true],
                    ['key' => 'subject_id', 'label' => 'Subject', 'type' => 'lookup', 'source' => 'subjects'],
                    ['key' => 'exam_date', 'label' => 'Date', 'type' => 'date'],
                    ['key' => 'starts_at', 'label' => 'Start', 'type' => 'time'],
                    ['key' => 'room', 'label' => 'Room'],
                ],
                'fields' => [
                    ['key' => 'exam_id', 'label' => 'Exam', 'type' => 'select', 'source' => 'exams', 'rules' => 'required|exists:exams,id'],
                    ['key' => 'school_class_id', 'label' => 'Class', 'type' => 'select', 'source' => 'classes', 'virtual' => true, 'rules' => 'nullable|exists:school_classes,id', 'blank' => 'All classes'],
                    ['key' => 'subject_id', 'label' => 'Subject', 'type' => 'select', 'source' => 'subjects', 'dependsOn' => 'school_class_id', 'rules' => 'required|exists:subjects,id'],
                    ['key' => 'exam_date', 'label' => 'Date', 'type' => 'date', 'rules' => 'required|date', 'default' => '@today'],
                    ['key' => 'starts_at', 'label' => 'Starts', 'type' => 'time', 'rules' => 'nullable'],
                    ['key' => 'ends_at', 'label' => 'Ends', 'type' => 'time', 'rules' => 'nullable'],
                    ['key' => 'room', 'label' => 'Room', 'type' => 'text', 'rules' => 'nullable|string|max:40'],
                ],
            ],

            'teacher-subjects' => [
                'title' => 'Class teacher assign',
                'one' => 'assignment',
                'description' => 'Pick a class, then its subject, then the teacher. Subjects come from Academics → Subjects (set class there).',
                'group' => 'Academics',
                'model' => TeacherSubject::class,
                'view' => self::ADMIN,
                'manage' => self::ADMIN,
                'order' => [['school_class_id', 'asc'], ['subject_id', 'asc'], ['id', 'desc']],
                'filters' => [
                    ['key' => 'school_class_id', 'label' => 'All classes', 'source' => 'classes'],
                ],
                'links' => [
                    ['label' => 'Academics (subjects)', 'href' => '/academics'],
                ],
                'columns' => [
                    ['key' => 'school_class_id', 'label' => 'Class', 'type' => 'lookup', 'source' => 'classes', 'empty' => 'All classes'],
                    ['key' => 'subject_id', 'label' => 'Subject', 'type' => 'lookup', 'source' => 'subjects', 'primary' => true],
                    ['key' => 'employee_id', 'label' => 'Teacher', 'type' => 'lookup', 'source' => 'class_teachers', 'empty' => '—'],
                ],
                'fields' => [
                    ['key' => 'school_class_id', 'label' => 'Class', 'type' => 'select', 'source' => 'classes', 'rules' => 'required|exists:school_classes,id', 'hint' => 'Select class first — subjects list will filter.'],
                    ['key' => 'subject_id', 'label' => 'Subject', 'type' => 'select', 'source' => 'subjects', 'dependsOn' => 'school_class_id', 'rules' => 'required|exists:subjects,id', 'hint' => 'Only subjects for this class (plus school-wide subjects).'],
                    ['key' => 'employee_id', 'label' => 'Teacher', 'type' => 'select', 'source' => 'class_teachers', 'rules' => 'required|exists:employees,id', 'hint' => 'From Employees (website group: Teacher). Panel login is created if missing.'],
                ],
                'prepare' => function (array $data, array $virtual, ?TeacherSubject $record) {
                    $employee = Employee::query()->find((int) ($data['employee_id'] ?? 0));
                    if (! $employee) {
                        return $data;
                    }

                    if (! $employee->user_id) {
                        $email = strtolower(trim((string) $employee->email));
                        if ($email === '') {
                            $email = 'teacher'.$employee->id.'@school.local';
                            $employee->email = $email;
                        }

                        $base = Str::before($email, '@') ?: ('teacher'.$employee->id);
                        $username = self::freeUsername($base);
                        $password = 'Teacher@'.$employee->id;

                        $user = User::query()->create([
                            'name' => $employee->name,
                            'email' => $email,
                            'username' => $username,
                            'password' => $password,
                            'portal_password' => $password,
                            'role' => User::ROLE_TEACHER,
                        ]);

                        $employee->user_id = $user->id;
                        $employee->save();
                    }

                    $data['user_id'] = $employee->user_id;

                    return $data;
                },
                'check' => function (array $data, ?TeacherSubject $record) {
                    $employeeId = (int) ($data['employee_id'] ?? 0);
                    $subjectId = (int) ($data['subject_id'] ?? 0);
                    $classId = (int) ($data['school_class_id'] ?? 0);

                    $dup = TeacherSubject::query()
                        ->where('employee_id', $employeeId)
                        ->where('subject_id', $subjectId)
                        ->where('school_class_id', $classId)
                        ->when($record, fn ($q) => $q->where('id', '!=', $record->id))
                        ->exists();

                    if ($dup) {
                        return ['employee_id' => 'This teacher is already assigned to that subject for this class.'];
                    }

                    $subject = Subject::query()->find($subjectId);
                    if ($subject && $subject->school_class_id && (int) $subject->school_class_id !== $classId) {
                        return ['subject_id' => 'This subject belongs to another class. Pick a subject for the selected class.'];
                    }

                    return null;
                },
            ],

            'account-heads' => [
                'title' => 'Income & expense heads',
                'one' => 'head',
                'description' => 'Named heads used on the accounts ledger.',
                'group' => 'Fees & Accounts',
                'model' => AccountHead::class,
                'view' => self::MONEY,
                'manage' => self::MONEY,
                'search' => ['name'],
                'order' => [['type', 'asc'], ['name', 'asc']],
                'columns' => [
                    ['key' => 'name', 'label' => 'Head', 'primary' => true],
                    ['key' => 'type', 'label' => 'Type', 'type' => 'badge', 'options' => self::options(['income' => 'Income', 'expense' => 'Expense'])],
                ],
                'fields' => [
                    ['key' => 'name', 'label' => 'Name', 'type' => 'text', 'rules' => 'required|string|max:80'],
                    ['key' => 'type', 'label' => 'Type', 'type' => 'select', 'rules' => 'required|in:income,expense', 'default' => 'income', 'options' => self::options(['income' => 'Income', 'expense' => 'Expense'])],
                ],
            ],

            'diaries' => [
                'title' => 'Daily diary',
                'one' => 'diary entry',
                'description' => 'Add daily class work / diary notes. Students see them under Daily diary in the portal.',
                'group' => 'Academics',
                'model' => Diary::class,
                'view' => self::TEACHING,
                'manage' => self::TEACHING,
                'search' => ['title', 'body'],
                'order' => [['entry_date', 'desc'], ['id', 'desc']],
                'created_by' => true,
                'filters' => [
                    ['key' => 'school_class_id', 'label' => 'All classes', 'source' => 'classes'],
                    ['key' => 'section_id', 'label' => 'All sections', 'source' => 'sections'],
                ],
                'columns' => [
                    ['key' => 'title', 'label' => 'Title', 'primary' => true],
                    ['key' => 'school_class_id', 'label' => 'Class', 'type' => 'lookup', 'source' => 'classes'],
                    ['key' => 'section_id', 'label' => 'Section', 'type' => 'lookup', 'source' => 'sections', 'empty' => 'All'],
                    ['key' => 'entry_date', 'label' => 'Date', 'type' => 'date'],
                ],
                'fields' => [
                    ['key' => 'school_class_id', 'label' => 'Class', 'type' => 'select', 'source' => 'classes', 'rules' => 'required|exists:school_classes,id'],
                    ['key' => 'section_id', 'label' => 'Section', 'type' => 'select', 'source' => 'sections', 'dependsOn' => 'school_class_id', 'blank' => 'Whole class', 'rules' => 'nullable|exists:sections,id'],
                    ['key' => 'entry_date', 'label' => 'Date', 'type' => 'date', 'rules' => 'required|date', 'default' => '@today'],
                    ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'rules' => 'required|string|max:160', 'wide' => true],
                    ['key' => 'body', 'label' => 'Today\'s work / notes', 'type' => 'textarea', 'rules' => 'nullable|string|max:5000', 'wide' => true],
                ],
            ],

            'question-papers' => [
                'title' => 'Question papers',
                'one' => 'paper',
                'description' => 'Exam question papers by subject. Publish when students may see them.',
                'group' => 'Examinations',
                'model' => QuestionPaper::class,
                'view' => self::TEACHING,
                'manage' => self::TEACHING,
                'search' => ['title', 'body'],
                'order' => [['id', 'desc']],
                'created_by' => true,
                'filters' => [['key' => 'exam_id', 'label' => 'All exams', 'source' => 'exams']],
                'columns' => [
                    ['key' => 'title', 'label' => 'Paper', 'primary' => true],
                    ['key' => 'exam_id', 'label' => 'Exam', 'type' => 'lookup', 'source' => 'exams'],
                    ['key' => 'subject_id', 'label' => 'Subject', 'type' => 'lookup', 'source' => 'subjects'],
                    ['key' => 'full_marks', 'label' => 'Marks', 'type' => 'number'],
                    ['key' => 'is_published', 'label' => 'Published', 'type' => 'bool'],
                ],
                'fields' => [
                    ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'rules' => 'required|string|max:160', 'wide' => true],
                    ['key' => 'exam_id', 'label' => 'Exam', 'type' => 'select', 'source' => 'exams', 'blank' => 'Not tied to an exam', 'rules' => 'nullable|exists:exams,id'],
                    ['key' => 'subject_id', 'label' => 'Subject', 'type' => 'select', 'source' => 'subjects', 'blank' => 'Any subject', 'rules' => 'nullable|exists:subjects,id'],
                    ['key' => 'full_marks', 'label' => 'Full marks', 'type' => 'number', 'rules' => 'required|integer|min:1|max:1000', 'default' => 100],
                    ['key' => 'body', 'label' => 'Questions', 'type' => 'textarea', 'rules' => 'nullable|string|max:20000', 'wide' => true],
                    ['key' => 'is_published', 'label' => 'Publish', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => false, 'wide' => true],
                ],
            ],

            'visitors' => [
                'title' => 'Visitor log',
                'one' => 'visitor',
                'description' => 'People who visit the school office.',
                'group' => 'Office',
                'model' => Visitor::class,
                'view' => self::OFFICE,
                'manage' => self::OFFICE,
                'search' => ['name', 'phone', 'purpose', 'to_meet'],
                'order' => [['visited_on', 'desc'], ['id', 'desc']],
                'columns' => [
                    ['key' => 'name', 'label' => 'Visitor', 'primary' => true],
                    ['key' => 'phone', 'label' => 'Phone'],
                    ['key' => 'purpose', 'label' => 'Purpose'],
                    ['key' => 'to_meet', 'label' => 'To meet'],
                    ['key' => 'visited_on', 'label' => 'Date', 'type' => 'date'],
                ],
                'fields' => [
                    ['key' => 'name', 'label' => 'Name', 'type' => 'text', 'rules' => 'required|string|max:120'],
                    ['key' => 'phone', 'label' => 'Phone', 'type' => 'text', 'rules' => 'nullable|string|max:20'],
                    ['key' => 'purpose', 'label' => 'Purpose', 'type' => 'text', 'rules' => 'required|string|max:160', 'wide' => true],
                    ['key' => 'to_meet', 'label' => 'Person to meet', 'type' => 'text', 'rules' => 'nullable|string|max:120'],
                    ['key' => 'visited_on', 'label' => 'Date', 'type' => 'date', 'rules' => 'required|date', 'default' => '@today'],
                    ['key' => 'in_time', 'label' => 'In', 'type' => 'time', 'rules' => 'nullable'],
                    ['key' => 'out_time', 'label' => 'Out', 'type' => 'time', 'rules' => 'nullable'],
                    ['key' => 'note', 'label' => 'Note', 'type' => 'text', 'rules' => 'nullable|string|max:255', 'wide' => true],
                ],
            ],

            'setup-entries' => [
                'title' => 'Setup entries',
                'one' => 'entry',
                'description' => 'Extra lists used around the school: houses, clubs, blood camps, extra fees labels.',
                'group' => 'Office',
                'model' => SetupEntry::class,
                'view' => self::ADMIN,
                'manage' => self::ADMIN,
                'search' => ['group_name', 'name', 'value'],
                'order' => [['group_name', 'asc'], ['position', 'asc'], ['name', 'asc']],
                'columns' => [
                    ['key' => 'group_name', 'label' => 'Group'],
                    ['key' => 'name', 'label' => 'Name', 'primary' => true],
                    ['key' => 'value', 'label' => 'Value'],
                    ['key' => 'position', 'label' => 'Order', 'type' => 'number'],
                ],
                'fields' => [
                    ['key' => 'group_name', 'label' => 'Group', 'type' => 'text', 'rules' => 'required|string|max:60', 'hint' => 'e.g. House, Club, Extra'],
                    ['key' => 'name', 'label' => 'Name', 'type' => 'text', 'rules' => 'required|string|max:80'],
                    ['key' => 'value', 'label' => 'Value', 'type' => 'text', 'rules' => 'nullable|string|max:160'],
                    ['key' => 'position', 'label' => 'Order', 'type' => 'number', 'rules' => 'required|integer|min:0|max:999', 'default' => 0],
                ],
            ],

            'notification-notes' => [
                'title' => 'Notification notes',
                'one' => 'note',
                'description' => 'Reusable note templates for push notifications and SMS.',
                'group' => 'Communication',
                'model' => NotificationNote::class,
                'view' => self::ADMIN,
                'manage' => self::ADMIN,
                'search' => ['title', 'body'],
                'order' => [['id', 'desc']],
                'columns' => [
                    ['key' => 'title', 'label' => 'Title', 'primary' => true],
                    ['key' => 'audience', 'label' => 'Audience', 'type' => 'badge', 'options' => self::options(['staff' => 'Staff', 'students' => 'Students', 'parents' => 'Parents', 'all' => 'Everyone'])],
                    ['key' => 'is_active', 'label' => 'Active', 'type' => 'bool'],
                ],
                'fields' => [
                    ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'rules' => 'required|string|max:160', 'wide' => true],
                    ['key' => 'body', 'label' => 'Note', 'type' => 'textarea', 'rules' => 'required|string|max:2000', 'wide' => true],
                    ['key' => 'audience', 'label' => 'Audience', 'type' => 'select', 'rules' => 'required|in:staff,students,parents,all', 'default' => 'staff', 'options' => self::options(['staff' => 'Staff', 'students' => 'Students', 'parents' => 'Parents', 'all' => 'Everyone'])],
                    ['key' => 'is_active', 'label' => 'Active template', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => true, 'wide' => true],
                ],
            ],

            ...WebsiteResources::all(),
        ];
    }
}
