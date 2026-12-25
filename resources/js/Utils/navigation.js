import {
    BookOpen,
    CalendarCheck,
    ClipboardList,
    Bell,
    CreditCard,
    Globe,
    GraduationCap,
    HardDrive,
    LayoutDashboard,
    LayoutGrid,
    Images,
    Library,
    Megaphone,
    MessageSquare,
    Package,
    Printer,
    BarChart3,
    Receipt,
    School,
    Search,
    Settings,
    Table2,
    Users,
    Video,
    Wallet,
} from 'lucide-vue-next';

const A = ['admin'];
const AT = ['admin', 'teacher'];
const AA = ['admin', 'accountant'];
const ATA = ['admin', 'teacher', 'accountant'];
const ALL = ['admin', 'teacher', 'accountant', 'staff'];

/**
 * Sidebar items — ordered by school workflow.
 * Prefer `permission` (checked against auth.user.permissions).
 * `roles` remains as a fallback when permission is not set.
 */
export const sidebarNav = [
    { name: 'Dashboard', href: '/dashboard', icon: LayoutDashboard, permission: 'dashboard' },

    {
        name: 'Academic', icon: School, children: [
            { section: 'Academic' },
            { name: 'Academics', href: '/academics', permission: 'academics', roles: A },
            { name: 'Class teacher assign', href: '/r/teacher-subjects', permission: 'teacher_subjects', roles: A },
            { name: 'Timetable', href: '/timetable', permission: 'timetable', roles: AT },
            { name: 'Teacher panel', href: '/teacher', permission: 'teacher_panel', roles: AT },
            { name: 'Attendance', href: '/attendance', permission: 'attendance', roles: AT },

            { section: 'Admission' },
            { name: 'Admission control', href: '/admissions', permission: 'admissions', roles: A },
            { name: 'Temporary admission', href: '/admissions/temp', permission: 'temp_admissions', roles: A },
            { name: 'Registration', href: '/registration', permission: 'registration', roles: A },

            { section: 'Student Details' },
            { name: 'Students', href: '/students', permission: 'students', roles: ATA },
            { name: 'Promotions', href: '/promotions', permission: 'promotions', roles: A },
            { name: 'ID & roll', href: '/tools/id-roll', permission: 'id_roll', roles: A },
            { name: 'Student logins', href: '/student-logins', permission: 'student_logins', roles: A },
            { name: 'Student leave', href: '/leaves/students', permission: 'student_leave', roles: A },

            { section: 'Card Management & Print' },
            { name: 'Card information', href: '/cards', permission: 'cards', roles: A },
            { name: 'Card validity', href: '/cards/validity', permission: 'card_validity', roles: A },
            { name: 'Admit card', href: '/settings/admit-card', permission: 'card_settings', roles: A, hideOnMobile: true },
            { name: 'ID card', href: '/settings/id-card', permission: 'card_settings', roles: A, hideOnMobile: true },
            { name: 'Testimonial', href: '/settings/testimonial', permission: 'card_settings', roles: A, hideOnMobile: true },
            { name: 'Certificate', href: '/settings/certificate', permission: 'card_settings', roles: A, hideOnMobile: true },
            { name: 'Marksheet', href: '/settings/marksheet', permission: 'card_settings', roles: A, hideOnMobile: true },
            { name: 'Admit Card', href: '/admit-cards', permission: 'print', roles: AT },
            { name: 'Registration Card', href: '/registration-cards', permission: 'print', roles: AT },
            { name: 'ID Card', href: '/print', permission: 'print', roles: A },
            { name: 'Testimonials', href: '/print/testimonials', permission: 'print', roles: A },
            { name: 'Certificate Generate', href: '/print/pass-certificates', permission: 'print', roles: A },
            { name: 'Marksheet Generate', href: '/print/marksheets', permission: 'print', roles: A },

            { section: 'Attachments Book & Homework' },
            { name: 'Daily diary', href: '/r/diaries', permission: 'diaries', roles: AT },
            { name: 'Assignments', href: '/r/homework', permission: 'homework', roles: AT },

            { section: 'Library' },
            { name: 'Overview', href: '/library', permission: 'library', roles: ALL },
            { name: 'Books', href: '/library/books', permission: 'library', roles: ALL },
            { name: 'Issue & return', href: '/library/issues', permission: 'library', roles: ALL },
        ]
    },
    {
        name: 'Online Exam', icon: ClipboardList, children: [
            { section: 'Online Exam' },
            { name: 'Online MCQ exam', href: '/online-exams', permission: 'online_exams', roles: AT },

            { section: 'Result sheet' },
            { name: 'Result sheet', href: '/results/sheet', permission: 'results', roles: AT },

            { section: 'Student seat plan' },
            { name: 'Seat plan', href: '/seat-plan', permission: 'seat_plan', roles: AT },
            { name: 'Seat token', href: '/seat-plan?style=token', permission: 'seat_plan', roles: AT },

            { section: 'Exam Routine' },
            { name: 'Exam routine', href: '/r/exam-routines', permission: 'exam_routines', roles: AT },

            { section: 'Exams & Results' },
            { name: 'Exams', href: '/r/exams', permission: 'exams', roles: AT },
            { name: 'Class test', href: '/class-tests', permission: 'marks', roles: AT },
            { name: 'Marks', href: '/marks', permission: 'marks', roles: AT },
            { name: 'Question bank', href: '/question-bank', permission: 'question_bank', roles: AT },
            { name: 'Question papers', href: '/question-papers', permission: 'question_papers', roles: AT },
            { name: 'Point control', href: '/points', permission: 'points', roles: A },
            { name: 'Results', href: '/results', permission: 'results', roles: AT },
            { name: 'Result control', href: '/results/control', permission: 'results_control', roles: A },
        ]
    },
    {
        name: 'Office Accounting', icon: Wallet, children: [
            { section: 'Office Accounting' },
            { name: 'Fee heads', href: '/r/fee-heads', permission: 'fee_heads', roles: AA },
            { name: 'Fees', href: '/fees', permission: 'fees', roles: AA },
            { name: 'Donation', href: '/donations', permission: 'fees', roles: AA },
            { name: 'Due list', href: '/dues', permission: 'dues', roles: AA },
            { name: 'Account heads', href: '/r/account-heads', permission: 'account_heads', roles: AA },
            { name: 'Income & expenses', href: '/r/transactions', permission: 'transactions', roles: AA },
            { name: 'Accounts', href: '/accounts', permission: 'accounts', roles: AA },

            { section: 'Inventory' },
            { name: 'Stock overview', href: '/inventory', permission: 'inventory', roles: AA },
            { name: 'Items', href: '/inventory/masters?tab=items', permission: 'inventory_masters', roles: AA },
            { name: 'Warehouses', href: '/inventory/masters?tab=warehouses', permission: 'inventory_masters', roles: AA },
            { name: 'Suppliers', href: '/inventory/masters?tab=suppliers', permission: 'inventory_masters', roles: AA },
            { name: 'Funds', href: '/inventory/masters?tab=funds', permission: 'inventory_masters', roles: AA },
            { name: 'Purchases', href: '/inventory/purchases', permission: 'inventory_purchases', roles: AA },
            { name: 'Distribution', href: '/inventory/distributions', permission: 'inventory_distributions', roles: AA },
            { name: 'Expenses', href: '/inventory/expenses', permission: 'inventory_expenses', roles: AA },

            { section: 'Activity reports' },
            { name: 'Daily report', href: '/reports/activity?period=daily', permission: 'accounts', roles: AA },
            { name: 'Weekly report', href: '/reports/activity?period=weekly', permission: 'accounts', roles: AA },
            { name: 'Monthly report', href: '/reports/activity?period=monthly', permission: 'accounts', roles: AA },
            { name: 'Yearly report', href: '/reports/activity?period=yearly', permission: 'accounts', roles: AA },
        ]
    },
    {
        name: 'Admin', icon: Users, children: [
            { section: 'Branch list' },

            { section: 'Reception' },
            { name: 'Visitor portal', href: '/r/visitors', permission: 'visitors', roles: ALL },
            { name: 'Transport', href: '/r/transport-routes', permission: 'transport', roles: ALL },
            { name: 'Hostels', href: '/r/hostels', permission: 'hostels', roles: ALL },

            { section: 'Employee' },
            { name: 'Employees', href: '/r/employees', permission: 'employees', roles: A },
            { name: 'Staff', href: '/staff', permission: 'staff', roles: A },
            { name: 'Roles', href: '/roles', permission: 'roles', roles: A },

            { section: 'Media & Live Class Room' },
            { name: 'Media', href: '/media', permission: 'media', roles: A },
            { name: 'Live class (Zoom)', href: '/live-class', permission: 'live_class', roles: AT },

            { section: 'Human Resource' },
            { name: 'Staff attendance', href: '/r/staff-attendance', permission: 'staff_attendance', roles: A },
            { name: 'Staff leave', href: '/r/leaves', permission: 'leaves', roles: A },
            { name: 'Payroll', href: '/payroll', permission: 'payroll', roles: A },
            { name: 'Holidays', href: '/r/holidays', permission: 'holidays', roles: ALL },

            { section: 'Messaging & Notifications' },
            { name: 'Push notification', href: '/push', permission: 'push', roles: A },
            { name: 'Notification notes', href: '/r/notification-notes', permission: 'notification_notes', roles: A },
            { name: 'Messages', href: '/messages', icon: MessageSquare, permission: 'messages', roles: ALL },
            { name: 'Live chat', href: '/live-chat', icon: MessageSquare, permission: 'messages', roles: ALL },
        ]
    },
    {
        name: 'Settings', icon: Settings, children: [
            { name: 'General Settings', href: '/settings/general', permission: 'settings', roles: A },
            { name: 'Custom domain', href: '/settings/domain', permission: 'settings', roles: A },
            { name: 'Payment gateway', href: '/settings/payments', permission: 'api_integrations', roles: A },
            { name: 'SMS gateway', href: '/sms/settings', permission: 'api_integrations', roles: A },
            { name: 'Attendance device API', href: '/settings/attendance-device', permission: 'api_integrations', roles: A },
            { name: 'Zoom API', href: '/settings/zoom', permission: 'api_integrations', roles: A },
            { name: 'Setup entries', href: '/r/setup-entries', permission: 'setup_entries', roles: A },
            { name: 'Control panel', href: '/control', permission: 'control_panel', roles: A },
            { name: 'Support desk', href: '/support', roles: A },
            { name: 'App QR login', href: '/app-qr', permission: 'dashboard', roles: ALL },

            { section: 'Frontend' },
            { name: 'Frontend theme', href: '/website/theme', permission: 'website', roles: A },
            { name: 'Theme 2 settings', href: '/website/theme-2', permission: 'website', roles: A, theme: '2' },
            { name: 'Theme 2 menu', href: '/r/t2-menus', permission: 'website', roles: A, theme: '2' },
            { name: 'Theme 2 slider', href: '/r/t2-sliders', permission: 'website', roles: A, theme: '2' },
            { name: 'Theme 2 messages', href: '/r/t2-messages', permission: 'website', roles: A, theme: '2' },
            { name: 'Theme 2 links', href: '/r/t2-links', permission: 'website', roles: A, theme: '2' },
            { name: 'Theme 2 important links', href: '/r/t2-important', permission: 'website', roles: A, theme: '2' },
            { name: 'Theme 2 gallery', href: '/r/t2-gallery', permission: 'website', roles: A, theme: '2' },
            { name: 'Theme 2 videos', href: '/r/t2-videos', permission: 'website', roles: A, theme: '2' },
            { name: 'Theme 3 settings', href: '/website/theme-3', permission: 'website', roles: A, theme: '3' },
            { name: 'Theme 3 menu', href: '/r/web-menus', permission: 'website', roles: A, theme: '3' },
            { name: 'Theme 3 slider', href: '/r/web-sliders', permission: 'website', roles: A, theme: '3' },
            { name: 'Theme 3 notices', href: '/r/notices', permission: 'website', roles: A, theme: '3' },
            { name: 'Theme 3 messages', href: '/r/web-messages', permission: 'website', roles: A, theme: '3' },
            { name: 'Theme 3 links', href: '/r/web-links', permission: 'website', roles: A, theme: '3' },
            { name: 'Theme 3 events', href: '/r/web-events', permission: 'website', roles: A, theme: '3' },
            { name: 'Theme 3 pages', href: '/r/web-pages', permission: 'website', roles: A, theme: '3' },
            { name: 'Theme 3 people', href: '/r/web-people', permission: 'website', roles: A, theme: '3' },
            { name: 'Theme 3 gallery', href: '/r/web-albums', permission: 'website', roles: A, theme: '3' },
            { name: 'Theme 3 videos', href: '/r/web-videos', permission: 'website', roles: A, theme: '3' },
            { name: 'Theme 3 downloads', href: '/r/web-downloads', permission: 'website', roles: A, theme: '3' },
            { name: 'Theme 4 settings', href: '/website/theme-4', permission: 'website', roles: A, theme: '4' },
            { name: 'Theme 4 menu', href: '/r/t4-menus', permission: 'website', roles: A, theme: '4' },
            { name: 'Theme 4 slider', href: '/r/t4-sliders', permission: 'website', roles: A, theme: '4' },
            { name: 'Theme 4 notices', href: '/r/notices', permission: 'website', roles: A, theme: '4' },
            { name: 'Theme 4 messages', href: '/r/t4-messages', permission: 'website', roles: A, theme: '4' },
            { name: 'Theme 4 links', href: '/r/t4-links', permission: 'website', roles: A, theme: '4' },
            { name: 'Theme 4 important links', href: '/r/t4-important', permission: 'website', roles: A, theme: '4' },
            { name: 'Theme 4 gallery', href: '/r/t4-gallery', permission: 'website', roles: A, theme: '4' },
            { name: 'Theme 4 videos', href: '/r/t4-videos', permission: 'website', roles: A, theme: '4' },
            { name: 'Website settings', href: '/website/settings', permission: 'website', roles: A, theme: '1' },
            { name: 'SEO', href: '/seo', icon: Search, permission: 'website', roles: A },
            { name: 'Website menu', href: '/r/web-menus', permission: 'website', roles: A, theme: '1' },
            { name: 'Home slider', href: '/r/web-sliders', permission: 'website', roles: A, theme: '1' },
            { name: 'Notices', href: '/r/notices', permission: 'website', roles: A, theme: '1' },
            { name: 'Messages', href: '/r/web-messages', permission: 'website', roles: A, theme: '1' },
            { name: 'Pages & courses', href: '/r/web-pages', permission: 'website', roles: A, theme: '1' },
            { name: 'Events', href: '/r/web-events', permission: 'website', roles: A, theme: '1' },
            { name: 'Committees & people', href: '/r/web-people', permission: 'website', roles: A, theme: '1' },
            { name: 'Photo gallery', href: '/r/web-albums', permission: 'website', roles: A, theme: '1' },
            { name: 'Video gallery', href: '/r/web-videos', permission: 'website', roles: A, theme: '1' },
            { name: 'Links & tickers', href: '/r/web-links', permission: 'website', roles: A, theme: '1' },
            { name: 'Downloads', href: '/r/web-downloads', permission: 'website', roles: A, theme: '1' },
            { name: 'Board results', href: '/r/web-board-results', permission: 'website', roles: A, theme: '1' },
            { name: 'Contact messages', href: '/r/web-contact-messages', permission: 'website', roles: A, theme: '1' },

            { section: 'SMS & Storage' },
            { name: 'SMS', href: '/sms', permission: 'sms', roles: ALL },
            { name: 'Storage cleanup', href: '/storage/cleanup', permission: 'storage_cleanup', roles: A },
        ]
    },
];

/** Items shown in the mobile bottom bar (a centre "+" action sits between 2 and 3). */
export const bottomNav = [
    { name: 'Academic', hub: 'Academic', icon: School },
    { name: 'Exam', hub: 'Online Exam', icon: ClipboardList },
    { name: 'Account', hub: 'Office Accounting', icon: Wallet },
    { name: 'Admin', hub: 'Admin', icon: Users },
];

const navLeaves = (item) => (
    item.children?.length
        ? item.children.flatMap(navLeaves)
        : item.href
            ? [[item.href, item.name]]
            : []
);

const navLeafEntries = sidebarNav.flatMap(navLeaves);

export const pageTitles = {
    ...Object.fromEntries(navLeafEntries),
    '/portal': 'Portal',
    '/profile': 'Profile',
    '/notifications': 'Notifications',
};

export const isActive = (url, href) => {
    const [uPath, uQs = ''] = String(url).split('?');
    const [hPath, hQs = ''] = String(href).split('?');

    if (hQs) {
        if (uPath !== hPath) return false;
        const uParams = new URLSearchParams(uQs);
        const hParams = new URLSearchParams(hQs);
        return [...hParams.entries()].every(([k, v]) => uParams.get(k) === v);
    }

    if (uPath === hPath) {
        const params = new URLSearchParams(uQs);
        // Bare path must not steal highlight from ?tab= siblings (e.g. Inventory masters).
        if (params.has('tab')) return false;
        // Seat token is its own menu item on the same path.
        if (hPath === '/seat-plan' && params.get('style') === 'token') return false;
        return true;
    }

    // Nested resource pages (e.g. /students/1), but not module roots matching their children.
    if (href === '/print' || href === '/inventory' || href === '/library') return false;
    return uPath.startsWith(hPath + '/');
};

export const isBranchActive = (url, item) => {
    if (item.active) return true;
    if (item.href && isActive(url, item.href)) return true;
    return item.children?.some((child) => isBranchActive(url, child)) ?? false;
};

export const navCacheHrefs = (items) =>
    items.flatMap((item) => [
        ...(item.href ? [item.href] : []),
        ...(item.children?.length ? navCacheHrefs(item.children) : []),
    ]);
