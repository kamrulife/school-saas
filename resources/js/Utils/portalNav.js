import {
    Activity,
    Bell,
    BookOpen,
    CalendarCheck,
    CalendarDays,
    ClipboardList,
    Download,
    FileSpreadsheet,
    IdCard,
    PenLine,
    LayoutDashboard,
    MessagesSquare,
    Package,
    Smartphone,
    UserRound,
    Video,
    Wallet,
    NotebookPen,
    UserPlus,
} from 'lucide-vue-next';

/** Student / parent portal sidebar (Bengali labels, like the school panel). */
export const portalNav = [
    { name: 'ড্যাশবোর্ড', href: '/portal', icon: LayoutDashboard, key: 'dashboard' },
    { name: 'অ্যাপ QR লগইন', href: '/portal/app-qr', icon: Smartphone, key: 'app-qr' },
    { name: 'প্রোফাইল', href: '/portal/profile', icon: UserRound, key: 'profile' },
    { name: 'নোটিশ বোর্ড', href: '/portal/notices', icon: Bell, key: 'notices' },
    { name: 'আবেদন', href: '/portal/leave', icon: ClipboardList, key: 'leave' },
    { name: 'ক্লাস রুটিন', href: '/portal/routine', icon: CalendarDays, key: 'routine' },
    { name: 'উপস্থিতি', href: '/portal/attendance', icon: CalendarCheck, key: 'attendance' },
    { name: 'জুম লাইভ ক্লাস', href: '/portal/live-class', icon: Video, key: 'live' },
    { name: 'দৈনিক হাজিরা', href: '/portal/daily-attendance', icon: UserPlus, key: 'daily-attendance', badge: 'নতুন' },
    { name: 'ফলাফল', href: '/portal/results', icon: FileSpreadsheet, key: 'results' },
    { name: 'ক্লাস টেস্ট', href: '/portal/class-tests', icon: PenLine, key: 'class-tests' },
    { name: 'অনলাইন পরীক্ষা', href: '/portal/online-exams', icon: ClipboardList, key: 'online-exams' },
    { name: 'অ্যাসাইনমেন্ট', href: '/portal/assignments', icon: BookOpen, key: 'assignments' },
    { name: 'দৈনিক পড়ালেখা', href: '/portal/diary', icon: NotebookPen, key: 'diary' },
    { name: 'অ্যাক্টিভিটি', href: '/portal/activity', icon: Activity, key: 'activity' },
    { name: 'ডাউনলোডসমূহ', href: '/portal/downloads', icon: Download, key: 'downloads' },
    { name: 'রেজিস্ট্রেশন কার্ড', href: '/portal/id-card', icon: IdCard, key: 'id-card' },
    { name: 'আইডি কার্ড', href: '/portal/student-id-card', icon: IdCard, key: 'student-id-card' },
    { name: 'অ্যাকাউন্টস', href: '/portal/accounts', icon: Wallet, key: 'accounts' },
    { name: 'ইনভেন্টরি বাকি', href: '/portal/inventory', icon: Package, key: 'inventory' },
];

export function portalActive(url, href) {
    const path = (url || '').split('?')[0];
    if (href === '/portal') return path === '/portal';
    return path === href || path.startsWith(href + '/');
}
