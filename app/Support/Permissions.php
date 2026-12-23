<?php

namespace App\Support;

use App\Models\User;

class Permissions
{
    /**
     * All assignable module permissions, grouped for the Roles UI.
     *
     * @return array<string, array<string, string>> group => [key => label]
     */
    public static function groups(): array
    {
        return [
            'Control' => [
                'dashboard' => 'Dashboard',
                'results_control' => 'Result control',
                'points' => 'Point control',
                'admissions' => 'Admission control',
                'temp_admissions' => 'Temporary admission',
                'registration' => 'Registration',
                'seat_plan' => 'Student seat plan',
                'attendance' => 'Attendance control',
                'cards' => 'Card information',
                'card_validity' => 'Card validity',
                'question_papers' => 'Question papers',
                'print' => 'Print & generate',
                'card_settings' => 'Card settings',
                'teacher_panel' => 'Teacher panel',
                'notification_notes' => 'Notification notes',
                'push' => 'Push notification',
                'setup_entries' => 'Setup entries',
                'visitors' => 'Visitor portal',
                'control_panel' => 'Control panel',
            ],
            'School' => [
                'students' => 'Students',
                'academics' => 'Academics',
                'promotions' => 'Promotions',
                'id_roll' => 'ID & roll',
                'student_logins' => 'Student logins',
                'homework' => 'Assignments',
                'diaries' => 'Daily diary',
                'teacher_subjects' => 'Class teacher assign',
                'student_leave' => 'Student leave',
            ],
            'Exams' => [
                'exams' => 'Exams',
                'exam_routines' => 'Exam routine',
                'marks' => 'Marks',
                'results' => 'Results',
                'question_bank' => 'Question bank',
                'online_exams' => 'Online MCQ exam',
                'timetable' => 'Timetable',
                'live_class' => 'Live class (Zoom)',
            ],
            'Accounts' => [
                'fee_heads' => 'Fee heads',
                'fees' => 'Fees',
                'dues' => 'Due list',
                'transactions' => 'Income & expenses',
                'account_heads' => 'Account heads',
                'accounts' => 'Accounts',
            ],
            'Inventory' => [
                'inventory' => 'Inventory overview',
                'inventory_masters' => 'Items, warehouses, suppliers, funds',
                'inventory_expenses' => 'Inventory expenses',
                'inventory_purchases' => 'Purchases',
                'inventory_distributions' => 'Distribution',
            ],
            'HR' => [
                'employees' => 'Employees',
                'leaves' => 'Staff leave',
                'staff_attendance' => 'Staff attendance',
                'payroll' => 'Payroll',
            ],
            'Office' => [
                'messages' => 'Messages',
                'sms' => 'SMS',
                'holidays' => 'Holidays',
                'library' => 'Library',
                'transport' => 'Transport',
                'hostels' => 'Hostels',
            ],
            'Frontend' => [
                'website' => 'Website & frontend',
                'media' => 'Media library',
            ],
            'Setup' => [
                'api_integrations' => 'API integrations',
                'branches' => 'Branches',
                'staff' => 'Staff accounts',
                'roles' => 'Roles & permissions',
                'backup' => 'Backup',
                'storage_cleanup' => 'Storage cleanup',
                'settings' => 'General settings',
            ],
        ];
    }

    /** @return list<string> */
    public static function keys(): array
    {
        return array_values(array_unique(array_merge(...array_map('array_keys', array_values(self::groups())))));
    }

    /** @return array<string, string> key => label */
    public static function labels(): array
    {
        $labels = [];
        foreach (self::groups() as $items) {
            foreach ($items as $key => $label) {
                $labels[$key] = $label;
            }
        }

        return $labels;
    }

    /** @return list<string> */
    public static function defaultsFor(string $role): array
    {
        $all = self::keys();

        return match ($role) {
            User::ROLE_ADMIN => $all,
            User::ROLE_TEACHER => [
                'dashboard', 'seat_plan', 'attendance', 'question_papers', 'print', 'teacher_panel',
                'visitors', 'students', 'homework', 'diaries',
                'exams', 'exam_routines', 'marks', 'results', 'question_bank', 'online_exams', 'timetable', 'live_class',
                'messages', 'sms', 'holidays', 'library', 'transport', 'hostels',
            ],
            User::ROLE_ACCOUNTANT => [
                'dashboard', 'visitors', 'students',
                'fee_heads', 'fees', 'dues', 'transactions', 'account_heads', 'accounts',
                'inventory', 'inventory_masters', 'inventory_expenses', 'inventory_purchases', 'inventory_distributions',
                'messages', 'sms', 'holidays', 'library', 'transport', 'hostels',
            ],
            User::ROLE_STAFF => [
                'dashboard', 'visitors',
                'messages', 'sms', 'holidays', 'library', 'transport', 'hostels',
            ],
            default => ['dashboard'],
        };
    }

    /**
     * Map a request path (no leading slash) to a permission key.
     */
    public static function forPath(string $path): ?string
    {
        $path = trim($path, '/');
        if ($path === '' || $path === 'dashboard' || str_starts_with($path, 'profile') || str_starts_with($path, 'notifications') || str_starts_with($path, 'sync')) {
            return null;
        }

        $map = [
            'results/control' => 'results_control',
            'results/sheet' => 'results',
            'control' => 'control_panel',
            'points' => 'points',
            'admissions/temp' => 'temp_admissions',
            'admissions' => 'admissions',
            'registration' => 'registration',
            'seat-plan' => 'seat_plan',
            'attendance' => 'attendance',
            'cards/validity' => 'card_validity',
            'cards' => 'cards',
            'question-papers' => 'question_papers',
            'admit-cards' => 'print',
            'registration-cards' => 'print',
            'print' => 'print',
            'settings/testimonial' => 'card_settings',
            'settings/certificate' => 'card_settings',
            'settings/marksheet' => 'card_settings',
            'settings/admit-card' => 'card_settings',
            'settings/id-card' => 'card_settings',
            'teacher' => 'teacher_panel',
            'r/notification-notes' => 'notification_notes',
            'push' => 'push',
            'r/setup-entries' => 'setup_entries',
            'r/visitors' => 'visitors',
            'students' => 'students',
            'student-logins' => 'student_logins',
            'academics' => 'academics',
            'promotions' => 'promotions',
            'tools/id-roll' => 'id_roll',
            'r/exams' => 'exams',
            'r/exam-routines' => 'exam_routines',
            'marks' => 'marks',
            'class-tests' => 'marks',
            'results' => 'results',
            'question-bank' => 'question_bank',
            'online-exams' => 'online_exams',
            'r/homework' => 'homework',
            'r/diaries' => 'diaries',
            'timetable' => 'timetable',
            'live-class' => 'live_class',
            'r/fee-heads' => 'fee_heads',
            'fees' => 'fees',
            'donations' => 'fees',
            'dues' => 'dues',
            'r/transactions' => 'transactions',
            'r/account-heads' => 'account_heads',
            'accounts' => 'accounts',
            'reports/activity' => 'accounts',
            'inventory/expenses' => 'inventory_expenses',
            'inventory/purchases' => 'inventory_purchases',
            'inventory/distributions' => 'inventory_distributions',
            'inventory/masters' => 'inventory_masters',
            'inventory/items' => 'inventory_masters',
            'inventory/suppliers' => 'inventory_masters',
            'inventory/warehouses' => 'inventory_masters',
            'inventory/funds' => 'inventory_masters',
            'inventory' => 'inventory',
            'r/employees' => 'employees',
            'r/leaves' => 'leaves',
            'leaves/students' => 'student_leave',
            'r/staff-attendance' => 'staff_attendance',
            'payroll' => 'payroll',
            'r/payroll' => 'payroll',
            'r/teacher-subjects' => 'teacher_subjects',
            'live-chat' => 'messages',
            'messages' => 'messages',
            'sms/settings' => 'api_integrations',
            'sms' => 'sms',
            'r/holidays' => 'holidays',
            'library' => 'library',
            'r/books' => 'library',
            'r/book-issues' => 'library',
            'r/transport-routes' => 'transport',
            'r/transport-assignments' => 'transport',
            'r/hostels' => 'hostels',
            'r/hostel-allocations' => 'hostels',
            'seo' => 'website',
            'website' => 'website',
            'r/t2-' => 'website',
            'r/web-' => 'website',
            'r/notices' => 'website',
            'settings/payments' => 'api_integrations',
            'settings/attendance-device' => 'api_integrations',
            'settings/zoom' => 'api_integrations',
            'staff' => 'staff',
            'branches' => 'branches',
            'roles' => 'roles',
            'backup' => 'backup',
            'media' => 'media',
            'storage/cleanup' => 'storage_cleanup',
            'settings/general' => 'settings',
        ];

        // Longest prefix match (supports prefixes like r/web-)
        $best = null;
        $bestLen = -1;
        foreach ($map as $prefix => $permission) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/') || str_starts_with($path, $prefix)) {
                // Avoid short keys matching unrelated paths (e.g. "sms" vs "smsx")
                if ($path !== $prefix && ! str_starts_with($path, $prefix.'/') && ! str_ends_with($prefix, '-')) {
                    continue;
                }
                $len = strlen($prefix);
                if ($len > $bestLen) {
                    $best = $permission;
                    $bestLen = $len;
                }
            }
        }

        // Generic resource catch for remaining /r/* that weren't mapped
        if ($best === null && str_starts_with($path, 'r/')) {
            return 'setup_entries';
        }

        return $best;
    }
}
