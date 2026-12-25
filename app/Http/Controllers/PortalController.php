<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\User;
use App\Services\BarcodeSvg;
use App\Services\PortalData;
use App\Services\QrSvg;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class PortalController extends Controller
{
    public function __construct(private readonly PortalData $portal) {}

    public function dashboard(Request $request): Response
    {
        $ctx = $this->portal->resolve($request);
        $user = $request->user();
        $student = $ctx['student'];
        $notices = $this->portal->notices($user, 8, $ctx['student']);

        if (! $student) {
            return Inertia::render('Portal/Home', [
                'page' => 'dashboard',
                'children' => $this->portal->childrenPayload($ctx['children']),
                'selected' => $ctx['selected'],
                'application' => $ctx['application'],
                'student' => null,
                'notices' => $notices,
                'attendance' => [],
                'homework' => [],
                'diaries' => [],
                'routine' => [],
                'results' => [],
                'class_tests' => [],
                'invoices' => [],
                'leaves' => [],
                'subjects' => [],
                'teachers' => [],
                'stats' => null,
                'todayRoutine' => [],
                'paymentGateways' => [],
            ]);
        }

        $attendance = $this->portal->attendance($student);
        $homework = $this->portal->homework($student, 12);
        $diaries = $this->portal->diaries($student, 8);
        $routine = $this->portal->routine($student);
        $results = $this->portal->results($student);
        $invoices = $this->portal->invoices($student);
        $today = (int) date('w'); // 0=Sun
        $todayRoutine = collect($routine)->where('day', $today)->values()->all();
        $dueTotal = collect($invoices)->sum(fn ($i) => (float) $i['due']);
        $present = collect($attendance)->where('status', 'present')->count();
        $absent = collect($attendance)->where('status', 'absent')->count();

        return Inertia::render('Portal/Home', [
            'page' => 'dashboard',
            'children' => $this->portal->childrenPayload($ctx['children']),
            'selected' => $ctx['selected'],
            'application' => $ctx['application'],
            'student' => $this->portal->studentCard($student),
            'notices' => $notices,
            'attendance' => $attendance,
            'homework' => $homework,
            'diaries' => $diaries,
            'routine' => $routine,
            'results' => $results,
            'class_tests' => $this->portal->classTests($student, 8),
            'invoices' => $invoices,
            'leaves' => $this->portal->leaves($student, 5),
            'subjects' => $this->portal->subjects($student),
            'teachers' => $this->portal->teachers($student),
            'todayRoutine' => $todayRoutine,
            'stats' => [
                'present' => $present,
                'absent' => $absent,
                'attendance_label' => $present || $absent ? "{$present}/".($present + $absent) : '—',
                'gpa' => $this->portal->latestGpa($student),
                'assignments' => count($homework),
                'diaries' => count($diaries),
                'unread_notices' => count($notices),
                'balance' => $dueTotal,
            ],
            'paymentGateways' => $this->portal->paymentGateways(),
        ]);
    }

    public function profile(Request $request): Response
    {
        return $this->page($request, 'profile', 'Portal/Profile', function ($student) {
            return ['student' => $this->portal->studentCard($student)];
        });
    }

    public function notices(Request $request): Response
    {
        return $this->page($request, 'notices', 'Portal/Notices', function ($student) use ($request) {
            $list = $this->portal->notices($request->user(), 100, $student);

            return [
                'notices' => $list,
                'categories' => collect($list)->pluck('category')->filter()->unique()->sort()->values()->all(),
            ];
        }, allowWithoutStudent: true);
    }

    public function noticeShow(Request $request, int $notice): Response
    {
        $ctx = $this->portal->resolve($request);
        $item = $this->portal->noticeFor($request->user(), $notice, $ctx['student']);
        abort_unless($item, 404);

        return Inertia::render('Portal/NoticeShow', [
            'page' => 'notices',
            'children' => $this->portal->childrenPayload($ctx['children']),
            'selected' => $ctx['selected'],
            'application' => $ctx['application'],
            'student' => $this->portal->studentCard($ctx['student']),
            'notice' => $item,
        ]);
    }

    public function leave(Request $request): Response
    {
        return $this->page($request, 'leave', 'Portal/Leave', function ($student) {
            return [
                'leaves' => $this->portal->leaves($student),
                'leaveTypes' => \App\Models\StudentLeave::TYPES,
            ];
        });
    }

    public function routine(Request $request): Response
    {
        return $this->page($request, 'routine', 'Portal/Routine', function ($student) {
            return ['routine' => $this->portal->routine($student)];
        });
    }

    public function attendance(Request $request): Response
    {
        return $this->page($request, 'attendance', 'Portal/Attendance', function ($student) {
            return ['attendance' => $this->portal->attendance($student, date('Y-01-01'))];
        });
    }

    public function pendingAttendanceCall(Request $request): \Illuminate\Http\JsonResponse
    {
        $ctx = $this->portal->resolve($request);
        $student = $ctx['student'] ?? null;
        if (! $student) {
            return response()->json(['call' => null]);
        }

        $schoolId = (int) ($student->school_id ?? $request->user()?->school_id ?? 0);
        $key = "attendance_call:{$schoolId}:{$student->id}";
        $call = \Illuminate\Support\Facades\Cache::pull($key);

        return response()->json(['call' => $call]);
    }

    public function liveClass(Request $request): Response
    {
        return $this->page($request, 'live', 'Portal/LiveClass', function ($student) {
            return ['live' => $this->portal->liveClasses($student)];
        });
    }

    public function dailyAttendance(Request $request): Response
    {
        return $this->page($request, 'daily-attendance', 'Portal/DailyAttendance', function ($student) {
            return ['rows' => $this->portal->deviceAttendance($student)];
        });
    }

    public function classTests(Request $request): Response
    {
        return $this->page($request, 'class-tests', 'Portal/ClassTests', function ($student) {
            return ['classTests' => $this->portal->classTests($student)];
        });
    }

    public function results(Request $request): Response
    {
        return $this->page($request, 'results', 'Portal/Results', function ($student) {
            return ['results' => $this->portal->results($student)];
        });
    }

    public function assignments(Request $request): Response
    {
        return $this->page($request, 'assignments', 'Portal/Assignments', function ($student) {
            return ['homework' => $this->portal->homework($student)];
        });
    }

    public function diary(Request $request): Response
    {
        return $this->page($request, 'diary', 'Portal/Diary', function ($student) {
            return ['diaries' => $this->portal->diaries($student)];
        });
    }

    public function activity(Request $request): Response
    {
        return $this->page($request, 'activity', 'Portal/Activity', function ($student) {
            $items = [];

            foreach ($this->portal->leaves($student, 10) as $l) {
                $items[] = [
                    'type' => 'leave',
                    'date' => $l['from_date'],
                    'category' => 'ছুটি',
                    'subject' => $l['status'] ?? '',
                    'title' => $l['reason'] ?: 'ছুটির আবেদন',
                    'meta' => trim(($l['from_date'] ?? '').(($l['to_date'] ?? null) && ($l['to_date'] !== $l['from_date']) ? ' – '.$l['to_date'] : '')),
                ];
            }

            foreach (array_slice($this->portal->homework($student, 12), 0, 12) as $h) {
                $items[] = [
                    'type' => 'homework',
                    'date' => $h['due_on'],
                    'category' => 'অ্যাসাইনমেন্ট',
                    'subject' => $h['subject'] ?: 'সাধারণ',
                    'title' => $h['title'],
                    'meta' => $h['due_label'] ?? null,
                    'state' => $h['due_state'] ?? null,
                ];
            }

            foreach (array_slice($this->portal->diaries($student, 10), 0, 10) as $d) {
                $items[] = [
                    'type' => 'diary',
                    'date' => $d['entry_date'],
                    'category' => 'ডায়েরি',
                    'subject' => 'পড়ালেখা',
                    'title' => $d['title'],
                    'meta' => null,
                ];
            }

            usort($items, fn ($a, $b) => strcmp((string) ($b['date'] ?? ''), (string) ($a['date'] ?? '')));

            return ['items' => array_slice($items, 0, 40)];
        });
    }

    public function downloads(Request $request): Response
    {
        return $this->page($request, 'downloads', 'Portal/Downloads', function () {
            return ['downloads' => $this->portal->downloads()];
        }, allowWithoutStudent: true);
    }

    public function idCard(Request $request): Response
    {
        return $this->page($request, 'id-card', 'Portal/IdCard', function ($student) {
            return [
                'student' => $this->portal->studentCard($student),
                'admit_exams' => $this->portal->admitExams($student),
            ];
        });
    }

    public function admitCard(Request $request, Exam $exam, QrSvg $qr, BarcodeSvg $barcode): Response
    {
        $ctx = $this->portal->resolve($request);
        $student = $ctx['student'];
        abort_unless($student, 404);

        if ($exam->school_class_id && (int) $exam->school_class_id !== (int) $student->school_class_id) {
            abort(403, 'This admit card is not for your class.');
        }

        if (
            $exam->academic_session_id
            && $student->academic_session_id
            && (int) $exam->academic_session_id !== (int) $student->academic_session_id
        ) {
            abort(403, 'This admit card is not for your session.');
        }

        $request->query->set('ids', (string) $student->id);
        $request->query->set('class_id', (string) $student->school_class_id);

        return app(PrintController::class)->admitCards($request, $exam, $qr, $barcode);
    }

    public function accounts(Request $request): Response
    {
        return $this->page($request, 'accounts', 'Portal/Accounts', function ($student) {
            return [
                'invoices' => $this->portal->invoices($student),
                'paymentGateways' => $this->portal->paymentGateways(),
            ];
        });
    }

    public function inventory(Request $request): Response
    {
        return $this->page($request, 'inventory', 'Portal/Inventory', function ($student) {
            return ['issues' => $this->portal->bookIssues($student)];
        });
    }

    public function studentFile(Request $request): SymfonyResponse
    {
        $ctx = $this->portal->resolve($request);
        abort_unless($ctx['student'], 404);

        return app(StudentController::class)->downloadFile($ctx['student']);
    }

    /**
     * @param  callable(?\App\Models\Student): array  $extra
     */
    private function page(Request $request, string $page, string $component, callable $extra, bool $allowWithoutStudent = false): Response
    {
        $ctx = $this->portal->resolve($request);
        $student = $ctx['student'];
        $base = [
            'page' => $page,
            'children' => $this->portal->childrenPayload($ctx['children']),
            'selected' => $ctx['selected'],
            'application' => $ctx['application'],
            'student' => $this->portal->studentCard($student),
        ];

        if (! $student) {
            return Inertia::render($component, [
                ...$base,
                ...($allowWithoutStudent ? $extra(null) : []),
            ]);
        }

        return Inertia::render($component, [...$base, ...$extra($student)]);
    }
}
