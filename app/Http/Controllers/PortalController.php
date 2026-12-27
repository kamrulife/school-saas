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
            return [
                'student' => $this->portal->studentCard($student),
                'profile' => [
                    'id' => $student->id,
                    'name' => $student->name,
                    'name_bn' => $student->name_bn,
                    'photo_url' => $student->photoUrl(),
                    'father_photo_url' => $student->fatherPhotoUrl(),
                    'mother_photo_url' => $student->motherPhotoUrl(),
                    'gender' => $student->gender ?? 'male',
                    'date_of_birth' => $student->date_of_birth?->toDateString() ?? '',
                    'blood_group' => $student->blood_group ?? '',
                    'religion' => $student->religion ?? '',
                    'birth_certificate_no' => $student->birth_certificate_no ?? '',
                    'phone' => $student->phone ?? '',
                    'email' => $student->email ?? '',
                    'present_address' => $student->present_address ?? '',
                    'village' => $student->village ?? '',
                    'post_office' => $student->post_office ?? '',
                    'upazila' => $student->upazila ?? '',
                    'district' => $student->district ?? '',
                    'permanent_address' => $student->permanent_address ?? '',
                    'medical_notes' => $student->medical_notes ?? '',
                    'father_name' => $student->father_name ?? '',
                    'father_nid' => $student->father_nid ?? '',
                    'father_phone' => $student->father_phone ?? '',
                    'father_occupation' => $student->father_occupation ?? '',
                    'mother_name' => $student->mother_name ?? '',
                    'mother_nid' => $student->mother_nid ?? '',
                    'mother_phone' => $student->mother_phone ?? '',
                    'mother_occupation' => $student->mother_occupation ?? '',
                    'guardian_name' => $student->guardian_name ?? '',
                    'guardian_relation' => $student->guardian_relation ?? '',
                    'guardian_phone' => $student->guardian_phone ?? '',
                    'emergency_name' => $student->emergency_name ?? '',
                    'emergency_relation' => $student->emergency_relation ?? '',
                    'emergency_phone' => $student->emergency_phone ?? '',
                    'previous_school' => $student->previous_school ?? '',
                    'previous_class' => $student->previous_class ?? '',
                    'previous_year' => $student->previous_year ?? '',
                    'previous_result' => $student->previous_result ?? '',
                    'previous_tc_no' => $student->previous_tc_no ?? '',
                    'previous_notes' => $student->previous_notes ?? '',
                ],
                'options' => [
                    'genders' => \App\Models\Student::GENDERS,
                    'blood_groups' => \App\Models\Student::BLOOD_GROUPS,
                ],
            ];
        });
    }

    public function updateProfile(Request $request, \App\Services\ImageOptimizer $optimizer): \Illuminate\Http\RedirectResponse
    {
        $ctx = $this->portal->resolve($request);
        $student = $ctx['student'];
        abort_unless($student, 404);

        $user = $request->user();
        abort_unless($user && (int) $student->school_id === (int) $user->school_id, 403);
        if ($user->branch_id && $student->branch_id && (int) $student->branch_id !== (int) $user->branch_id) {
            abort(403);
        }

        $phone = ['nullable', 'string', 'regex:/^[0-9+\-\s]{6,20}$/'];
        $nid = ['nullable', 'string', 'regex:/^[0-9]{10,17}$/'];

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'name_bn' => ['nullable', 'string', 'max:120'],
            'photo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'remove_photo' => ['boolean'],
            'father_photo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'remove_father_photo' => ['boolean'],
            'mother_photo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'remove_mother_photo' => ['boolean'],
            'gender' => ['required', \Illuminate\Validation\Rule::in(\App\Models\Student::GENDERS)],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'blood_group' => ['nullable', \Illuminate\Validation\Rule::in(\App\Models\Student::BLOOD_GROUPS)],
            'religion' => ['nullable', 'string', 'max:30'],
            'birth_certificate_no' => ['nullable', 'string', 'max:30'],
            'phone' => [...$phone, \Illuminate\Validation\Rule::unique('students', 'phone')->ignore($student->id)],
            'email' => ['nullable', 'email', 'max:255', \Illuminate\Validation\Rule::unique('students', 'email')->ignore($student->id)],
            'present_address' => ['nullable', 'string', 'max:255'],
            'village' => ['nullable', 'string', 'max:80'],
            'post_office' => ['nullable', 'string', 'max:80'],
            'upazila' => ['nullable', 'string', 'max:80'],
            'district' => ['nullable', 'string', 'max:80'],
            'permanent_address' => ['nullable', 'string', 'max:255'],
            'medical_notes' => ['nullable', 'string', 'max:2000'],

            'father_name' => ['nullable', 'string', 'max:120'],
            'father_nid' => $nid,
            'father_phone' => $phone,
            'father_occupation' => ['nullable', 'string', 'max:80'],
            'mother_name' => ['nullable', 'string', 'max:120'],
            'mother_nid' => $nid,
            'mother_phone' => $phone,
            'mother_occupation' => ['nullable', 'string', 'max:80'],
            'guardian_name' => ['nullable', 'string', 'max:120'],
            'guardian_relation' => ['nullable', 'string', 'max:50'],
            'guardian_phone' => $phone,

            'emergency_name' => ['nullable', 'string', 'max:120'],
            'emergency_relation' => ['nullable', 'string', 'max:50'],
            'emergency_phone' => ['required', 'string', 'regex:/^[0-9+\-\s]{6,20}$/'],

            'previous_school' => ['nullable', 'string', 'max:160'],
            'previous_class' => ['nullable', 'string', 'max:50'],
            'previous_year' => ['nullable', 'string', 'max:10'],
            'previous_result' => ['nullable', 'string', 'max:50'],
            'previous_tc_no' => ['nullable', 'string', 'max:50'],
            'previous_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $allowedFields = [
            'name', 'name_bn', 'gender', 'date_of_birth', 'blood_group', 'religion',
            'birth_certificate_no', 'phone', 'email', 'present_address', 'village',
            'post_office', 'upazila', 'district', 'permanent_address', 'medical_notes',
            'father_name', 'father_nid', 'father_phone', 'father_occupation',
            'mother_name', 'mother_nid', 'mother_phone', 'mother_occupation',
            'guardian_name', 'guardian_relation', 'guardian_phone',
            'emergency_name', 'emergency_relation', 'emergency_phone',
            'previous_school', 'previous_class', 'previous_year', 'previous_result',
            'previous_tc_no', 'previous_notes',
        ];

        $attributes = collect($data)->only($allowedFields)->all();

        foreach (['photo' => 'student', 'father_photo' => 'father', 'mother_photo' => 'mother'] as $field => $prefix) {
            if ($request->hasFile($field)) {
                if ($student->{$field}) {
                    \Illuminate\Support\Facades\Storage::disk('students')->delete($student->{$field});
                }
                try {
                    $contents = $optimizer->toWebp($request->file($field), 200 * 1024, 512, square: true);
                } catch (\RuntimeException) {
                    throw \Illuminate\Validation\ValidationException::withMessages([$field => 'This image could not be processed. Try a different file.']);
                }
                $filename = $prefix.'-'.\Illuminate\Support\Str::uuid().'.webp';
                \Illuminate\Support\Facades\Storage::disk('students')->put($filename, $contents);
                $attributes[$field] = $filename;
            } elseif ($request->boolean('remove_'.$field)) {
                if ($student->{$field}) {
                    \Illuminate\Support\Facades\Storage::disk('students')->delete($student->{$field});
                }
                $attributes[$field] = null;
            }
        }

        $student->update($attributes);

        \App\Models\Activity::record($user->id, 'student.profile_updated', "Updated student profile {$student->name} ({$student->student_uid})");

        return back()->with('success', 'প্রোফাইল সফলভাবে আপডেট হয়েছে।');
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

    public function studentIdCard(Request $request, QrSvg $qr, BarcodeSvg $barcode): Response
    {
        return $this->page($request, 'student-id-card', 'Portal/StudentIdCard', function ($student) use ($qr, $barcode) {
            $settings = app(\App\Services\SiteSettings::class);
            $web = app(\App\Services\WebsiteSettings::class);
            $student->loadMissing(['school', 'schoolClass', 'section', 'academicSession']);
            $fullName = trim((string) ($student->school?->name ?: $web->schoolName() ?: $settings->get('site_name')));
            $address = trim(preg_replace('/\s+/u', ' ', str_replace(["\r\n", "\n", "\r"], ', ', (string) $web->get('web_address'))));
            $website = (string) ($web->get('web_website') ?: $web->get('web_url') ?: parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'school.edu.bd');
            $website = preg_replace('#^https?://#i', '', $website) ?: 'school.edu.bd';
            $tagline = trim((string) ($settings->get('id_card_tagline')
                ?: $web->get('web_tagline')
                ?: $web->get('web_motto')
                ?: 'Student Identity Card'));

            $uid = (string) ($student->student_uid ?? '');
            $classLabel = trim(collect([
                $student->schoolClass?->name,
                $student->section?->name,
            ])->filter()->implode(' - '));

            return [
                'school' => [
                    'full_name' => $fullName,
                    'tagline' => $tagline !== '' ? $tagline : 'Student Identity Card',
                    'logo' => $settings->url($settings->get('id_card_logo'))
                        ?: $settings->url($settings->get('favicon'))
                        ?: $settings->url($settings->get('header_logo')),
                    'phone' => (string) $web->get('web_phone'),
                    'email' => (string) $web->get('web_email'),
                    'address' => $address,
                    'website' => $website,
                    'signature' => $settings->url($settings->get('id_card_signature'))
                        ?: $settings->url($settings->get('marksheet_signature')),
                ],
                'card' => [
                    'id' => $student->id,
                    'name' => $student->name_bn ?: $student->name,
                    'initial' => mb_substr((string) ($student->name_bn ?: $student->name ?: '?'), 0, 1),
                    'photo_url' => $student->photo_url,
                    'class_label' => $classLabel ?: 'Student',
                    'father_name' => (string) ($student->father_name ?: '—'),
                    'blood_group' => (string) ($student->blood_group ?: '—'),
                    'father_phone' => (string) ($student->father_phone ?: $student->phone ?: '—'),
                    'student_uid' => $uid ?: '—',
                    'barcode' => $uid !== '' ? $barcode->render(url('/id/'.$uid), 2, 40) : '',
                    'qr' => $uid !== '' ? $qr->render($uid, 180) : '',
                ],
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
