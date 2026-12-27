<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Exam;
use App\Models\Invoice;
use App\Models\Student;
use App\Services\BarcodeSvg;
use App\Services\GradeBook;
use App\Services\QrSvg;
use App\Services\SiteSettings;
use App\Services\WebsiteSettings;
use App\Support\Bn;
use App\Support\Lookups;
use App\Support\WebUploads;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class PrintController extends Controller
{
    public function idCards(Request $request, QrSvg $qr, BarcodeSvg $barcode): Response
    {
        $students = $this->students($request);
        $settings = app(SiteSettings::class);
        $web = app(WebsiteSettings::class);
        $fullName = $this->schoolName($settings, $web);
        $address = trim(preg_replace('/\s+/u', ' ', str_replace(["\r\n", "\n", "\r"], ', ', (string) $web->get('web_address'))));
        $website = (string) ($web->get('web_website') ?: $web->get('web_url') ?: parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'school.edu.bd');
        $website = preg_replace('#^https?://#i', '', $website) ?: 'school.edu.bd';
        $tagline = trim((string) ($settings->get('id_card_tagline')
            ?: $web->get('web_tagline')
            ?: $web->get('web_motto')
            ?: 'Student Identity Card'));

        return Inertia::render('Print/IdCards', [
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
            'students' => $students->map(fn (Student $s) => $this->card($s, $qr, $barcode))->values(),
        ]);
    }

    public function admitCards(Request $request, Exam $exam, QrSvg $qr, BarcodeSvg $barcode): Response
    {
        $classId = (int) ($request->query('class_id') ?: $exam->school_class_id);
        $ids = collect(explode(',', (string) $request->query('ids', '')))
            ->map(fn ($id) => (int) trim($id))
            ->filter()
            ->values();

        $students = Student::with(['schoolClass', 'section', 'academicSession', 'group'])
            ->where('status', 'active')
            ->when($exam->academic_session_id, fn ($q) => $q->where('academic_session_id', $exam->academic_session_id))
            ->when($classId, fn ($q) => $q->where('school_class_id', $classId))
            ->when($ids->isNotEmpty(), fn ($q) => $q->whereIn('id', $ids))
            ->orderBy('roll_no')
            ->orderBy('name')
            ->get();

        $settings = app(SiteSettings::class);
        $web = app(WebsiteSettings::class);
        $address = trim(preg_replace('/\s+/u', ' ', str_replace(["\r\n", "\n", "\r"], ', ', $web->get('web_address'))));

        return Inertia::render('Print/AdmitCards', [
            'exam' => [
                'id' => $exam->id,
                'name' => $exam->name,
                'type' => $this->admitExamType($exam->name),
            ],
            'school' => [
                'name' => $this->schoolName($settings, $web),
                'address' => $address,
                'phone' => $web->get('web_phone'),
                'logo' => $settings->url($settings->get('admit_card_logo'))
                    ?: $settings->url($settings->get('favicon'))
                    ?: $settings->url($settings->get('header_logo')),
                'signature' => $settings->url($settings->get('admit_card_signature'))
                    ?: $settings->url($settings->get('marksheet_signature')),
            ],
            'students' => $students->map(function (Student $s) use ($exam, $qr, $barcode) {
                $uid = (string) ($s->student_uid ?? '');
                $scanUrl = url('/admit/'.$exam->id.'/'.$uid);

                return [
                    'id' => $s->id,
                    'name' => $s->name_bn ?: $s->name,
                    'father' => (string) ($s->father_name ?? ''),
                    'division' => (string) ($s->group?->name ?: $s->section?->name ?: ''),
                    'class_name' => (string) ($s->schoolClass?->name ?? ''),
                    'roll_no' => $s->roll_no === null ? '' : (string) $s->roll_no,
                    'session' => (string) ($s->academicSession?->name ?? ''),
                    'uid' => $uid,
                    'qr' => $qr->render($scanUrl, 200),
                    'barcode' => $barcode->render($uid !== '' ? $uid : (string) $s->id, 3, 36),
                ];
            })->values(),
        ]);
    }

    public function teacherCards(QrSvg $qr, BarcodeSvg $barcode): Response
    {
        $employees = Employee::query()->where('status', 'active')->orderBy('name')->limit(200)->get();
        $settings = app(SiteSettings::class);
        $web = app(WebsiteSettings::class);
        $fullName = $this->schoolName($settings, $web);
        $address = trim(preg_replace('/\s+/u', ' ', str_replace(["\r\n", "\n", "\r"], ', ', (string) $web->get('web_address'))));
        $website = (string) ($web->get('web_website') ?: $web->get('web_url') ?: parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'school.edu.bd');
        $website = preg_replace('#^https?://#i', '', $website) ?: 'school.edu.bd';
        $tagline = trim((string) ($web->get('web_tagline') ?: $web->get('web_motto') ?: 'Staff Identity Card'));

        return Inertia::render('Print/TeacherCards', [
            'school' => [
                'full_name' => $fullName,
                'tagline' => $tagline !== '' ? $tagline : 'Staff Identity Card',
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
            'staff' => $employees->map(function (Employee $e) use ($qr, $barcode) {
                $name = trim((string) $e->name);
                $code = 'EMP'.str_pad((string) $e->id, 4, '0', STR_PAD_LEFT);

                return [
                    'id' => $e->id,
                    'name' => $name !== '' ? $name : '—',
                    'initial' => mb_strtoupper(mb_substr($name !== '' ? $name : 'S', 0, 1)),
                    'designation' => (string) ($e->designation ?: '—'),
                    'department' => (string) ($e->department ?: '—'),
                    'phone' => (string) ($e->phone ?: '—'),
                    'email' => (string) ($e->email ?: '—'),
                    'staff_id' => $code,
                    'photo_url' => WebUploads::url($e->photo),
                    'barcode' => $barcode->render(url('/teachers/'.$e->id), 2, 40),
                    'qr' => $qr->render($code, 180),
                ];
            })->values(),
        ]);
    }

    public function seatPlan(Request $request, Exam $exam): Response
    {
        $style = (string) $request->query('style', 'plan1');
        $styles = ['plan1', 'plan2', 'small', 'plan1-bn', 'plan2-bn', 'small-bn'];
        if (! in_array($style, $styles, true)) {
            $style = 'plan1';
        }

        $cols = max(2, min(10, (int) $request->query('cols', str_starts_with($style, 'small') ? 8 : 5)));
        $rowCount = max(2, min(14, (int) $request->query('rows', str_starts_with($style, 'small') ? 12 : 6)));
        $capacity = $cols * $rowCount;

        $classIds = collect(explode(',', (string) $request->query('class_ids', '')))
            ->map(fn ($id) => (int) trim($id))
            ->filter()
            ->unique()
            ->values();

        if ($classIds->isEmpty()) {
            $legacy = (int) ($request->query('class_id') ?: $exam->school_class_id);
            if ($legacy) {
                $classIds = collect([$legacy]);
            }
        }

        $rooms = collect(explode(',', (string) $request->query('rooms', '')))
            ->map(fn ($r) => trim($r))
            ->filter()
            ->unique()
            ->values();

        if ($rooms->isEmpty()) {
            $legacyRoom = trim((string) $request->query('room', ''));
            $page = max(1, (int) $request->query('page', 1));
            $rooms = collect([$legacyRoom !== '' ? $legacyRoom : 'Room '.$page]);
        }

        $students = Student::with(['schoolClass', 'section'])
            ->where('status', 'active')
            ->when($exam->academic_session_id, fn ($q) => $q->where('academic_session_id', $exam->academic_session_id))
            ->when($classIds->isNotEmpty(), fn ($q) => $q->whereIn('school_class_id', $classIds->all()))
            ->orderBy('school_class_id')
            ->orderBy('section_id')
            ->orderBy('roll_no')
            ->orderBy('name')
            ->get();

        $total = $students->count();
        $extra = 1;
        while ($rooms->count() * $capacity < max(1, $total)) {
            $rooms->push('Extra-'.$extra);
            $extra++;
        }

        $classLabel = $students->pluck('schoolClass.name')->filter()->unique()->values()->implode(', ');
        $sheets = [];

        foreach ($rooms as $roomIndex => $roomName) {
            $chunk = $students->slice($roomIndex * $capacity, $capacity)->values();
            if ($chunk->isEmpty() && $roomIndex > 0) {
                continue;
            }

            $grid = [];
            $index = 0;
            for ($r = 0; $r < $rowCount; $r++) {
                $line = [];
                for ($c = 0; $c < $cols; $c++) {
                    $student = $chunk->get($index);
                    $line[] = $student ? [
                        'id' => $student->id,
                        'name' => $student->name_bn ?: $student->name,
                        'roll_no' => $student->roll_no === null ? '' : (string) $student->roll_no,
                        'class_name' => (string) ($student->schoolClass?->name ?? ''),
                        'section_name' => (string) ($student->section?->name ?? ''),
                        'seat_no' => ($roomIndex * $capacity) + $index + 1,
                        'photo_url' => $student->photoUrl(),
                        'initial' => mb_substr((string) ($student->name_bn ?: $student->name ?: 'শ'), 0, 1),
                    ] : null;
                    $index++;
                }
                $grid[] = $line;
            }

            $sheetClasses = $chunk->pluck('schoolClass.name')->filter()->unique()->values()->implode(', ');

            $sheets[] = [
                'meta' => [
                    'room' => $roomName,
                    'class_name' => $sheetClasses !== '' ? $sheetClasses : $classLabel,
                    'cols' => $cols,
                    'rows' => $rowCount,
                    'page' => $roomIndex + 1,
                    'total_pages' => 0,
                    'total_students' => $total,
                    'seated' => $chunk->count(),
                    'capacity' => $capacity,
                ],
                'grid' => $grid,
            ];
        }

        if ($sheets === []) {
            $sheets[] = [
                'meta' => [
                    'room' => $rooms->first() ?: 'Room 1',
                    'class_name' => $classLabel,
                    'cols' => $cols,
                    'rows' => $rowCount,
                    'page' => 1,
                    'total_pages' => 1,
                    'total_students' => 0,
                    'seated' => 0,
                    'capacity' => $capacity,
                ],
                'grid' => array_fill(0, $rowCount, array_fill(0, $cols, null)),
            ];
        }

        $totalPages = count($sheets);
        foreach ($sheets as $i => $sheet) {
            $sheets[$i]['meta']['total_pages'] = $totalPages;
            $sheets[$i]['meta']['page'] = $i + 1;
        }

        $settings = app(SiteSettings::class);
        $web = app(WebsiteSettings::class);
        $address = trim(preg_replace('/\s+/u', ' ', str_replace(["\r\n", "\n", "\r"], ', ', (string) $web->get('web_address'))));

        $payload = [
            'exam' => [
                'id' => $exam->id,
                'name' => $exam->name,
                'starts_on' => $exam->starts_on?->toDateString(),
                'ends_on' => $exam->ends_on?->toDateString(),
            ],
            'school' => [
                'name' => $this->schoolName($settings, $web),
                'address' => $address,
                'phone' => (string) $web->get('web_phone'),
                'logo' => $settings->url($settings->get('favicon'))
                    ?: $settings->url($settings->get('header_logo')),
            ],
        ];

        if ($request->boolean('token')) {
            $tokens = [];
            foreach ($sheets as $sheet) {
                foreach ($sheet['grid'] as $rowIndex => $line) {
                    foreach ($line as $colIndex => $seat) {
                        if (! $seat) {
                            continue;
                        }
                        $tokens[] = [
                            'name' => $seat['name'],
                            'roll_no' => Bn::digits($seat['roll_no']),
                            'class_name' => trim($seat['class_name'].($seat['section_name'] !== '' ? ' - '.$seat['section_name'] : '')),
                            'room' => (string) $sheet['meta']['room'],
                            'row' => Bn::digits($rowIndex + 1),
                            'col' => Bn::digits($colIndex + 1),
                            'seat_no' => Bn::digits($seat['seat_no']),
                            'photo_url' => $seat['photo_url'] ?? null,
                            'initial' => $seat['initial'] ?? '',
                        ];
                    }
                }
            }

            return Inertia::render('Print/SeatTokens', $payload + ['tokens' => $tokens]);
        }

        return Inertia::render('Print/SeatPlan', $payload + [
            'sheets' => $sheets,
            'style' => $style,
        ]);
    }

    public function receipt(Invoice $invoice): Response
    {
        $invoice->load(['student.schoolClass', 'student.section']);

        $payments = $invoice->payments()
            ->where('school_id', $invoice->school_id)
            ->when($invoice->branch_id !== null, fn ($q) => $q->where('branch_id', $invoice->branch_id))
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $payment = $payments->last();
        abort_unless($payment, 404);

        $invoiceTotal = max(0.0, (float) $invoice->amount - (float) $invoice->discount);
        $cumulativePaid = 0.0;

        $history = $payments->map(function ($p) use ($invoiceTotal, &$cumulativePaid) {
            $amount = (float) $p->amount;
            $cumulativePaid += $amount;
            $remainingDue = max(0.0, round($invoiceTotal - $cumulativePaid, 2));

            return [
                'receipt_no' => $p->receipt_no,
                'paid_at' => $p->paid_on?->toDateString() ?? $p->created_at?->toDateString(),
                'method' => $p->method,
                'amount' => $amount,
                'cumulative_paid' => round($cumulativePaid, 2),
                'remaining_due' => $remainingDue,
            ];
        })->values();

        return Inertia::render('Print/Receipt', [
            'invoice' => [
                'invoice_no' => $invoice->invoice_no,
                'title' => $invoice->title,
                'amount' => $invoice->amount,
                'discount' => $invoice->discount,
                'paid' => $invoice->paid,
                'due' => $invoice->due(),
                'status' => $invoice->status,
            ],
            'student' => [
                'name' => $invoice->student?->name,
                'student_uid' => $invoice->student?->student_uid,
                'class_name' => $invoice->student?->schoolClass?->name,
                'section_name' => $invoice->student?->section?->name,
            ],
            'payment' => [
                'receipt_no' => $payment->receipt_no,
                'amount' => $payment->amount,
                'method' => $payment->method,
                'reference' => $payment->reference,
                'paid_on' => $payment->paid_on?->toDateString(),
            ],
            'history' => $history,
        ]);
    }

    public function certificate(Request $request, Student $student, QrSvg $qr, BarcodeSvg $barcode, GradeBook $grades): Response
    {
        $kind = $this->certificateKind($request);
        $student->load(['schoolClass', 'section', 'academicSession', 'group']);
        $sheet = null;

        if ($examId = (int) $request->query('exam_id')) {
            $exam = Exam::query()->findOrFail($examId);
            if (trim((string) $request->query('exam_name', '')) === '') {
                $request->query->set('exam_name', (string) $exam->name);
            }
            try {
                $sheet = $grades->sheet($exam, $student);
            } catch (\Throwable) {
                $sheet = null;
            }

            if ($request->boolean('require_pass')) {
                abort_unless($this->sheetPassed($sheet), 404);
            }
        }

        return Inertia::render('Print/Certificate', [
            'kind' => $kind,
            'school' => $this->certificateSchool($request),
            'student' => $this->certificateStudent($student, $request, $qr, $barcode, $sheet),
            'students' => null,
        ]);
    }

    public function certificatesBatch(Request $request, QrSvg $qr, BarcodeSvg $barcode, GradeBook $grades): Response
    {
        $kind = $this->certificateKind($request);
        $examId = (int) $request->query('exam_id');
        abort_unless($examId > 0, 404);

        $exam = Exam::query()->findOrFail($examId);
        $classId = (int) $request->query('class_id');
        $passedOnly = $request->boolean('passed_only');

        if (trim((string) $request->query('exam_name', '')) === '') {
            $request->query->set('exam_name', (string) $exam->name);
        }

        $payload = $this->certificateStudentsForExam($exam, $classId > 0 ? $classId : null, $request, $qr, $barcode, $grades, $passedOnly);

        return Inertia::render('Print/Certificate', [
            'kind' => $kind,
            'school' => $this->certificateSchool($request),
            'student' => $payload->first(),
            'students' => $payload,
        ]);
    }

    public function passCertificates(Request $request, GradeBook $grades): Response
    {
        $examId = (int) $request->query('exam_id');
        $classId = (int) $request->query('class_id');
        $passers = [];

        if ($examId > 0) {
            $exam = Exam::query()->findOrFail($examId);
            $passers = $this->passerRows($exam, $classId > 0 ? $classId : null, $grades);
        }

        $settings = app(SiteSettings::class);

        return Inertia::render('Admin/Print/PassCertificates', [
            'lookups' => Lookups::many(['classes', 'exams', 'students']),
            'filters' => [
                'exam_id' => $examId > 0 ? $examId : null,
                'class_id' => $classId > 0 ? $classId : null,
            ],
            'passers' => $passers,
            'background' => [
                'url' => $settings->url($settings->get('certificate_background'))
                    ?: '/images/certificates/proshongsa-bg-landscape.png',
                'has_custom' => (bool) $settings->get('certificate_background'),
            ],
        ]);
    }

    public function picker(): Response
    {
        return Inertia::render('Admin/Print/Index', [
            'lookups' => Lookups::many(['classes', 'sections', 'students']),
        ]);
    }

    public function testimonials(): Response
    {
        return Inertia::render('Admin/Print/Testimonials', [
            'lookups' => Lookups::many(['classes', 'exams', 'students']),
        ]);
    }

    public function marksheets(): Response
    {
        return Inertia::render('Admin/Print/Marksheets', [
            'lookups' => Lookups::many(['classes', 'exams', 'students']),
        ]);
    }

    private function certificateKind(Request $request): string
    {
        $kind = $request->query('kind', 'character');
        abort_unless(in_array($kind, ['character', 'tc', 'certificate'], true), 404);

        return $kind;
    }

    /** @param  array{rows?: list<array<string, mixed>>, gpa: float|null, failed: bool}|null  $sheet */
    private function sheetPassed(?array $sheet): bool
    {
        if ($sheet === null) {
            return false;
        }

        $hasMarks = collect($sheet['rows'] ?? [])->contains(
            fn ($r) => ($r['marks'] ?? null) !== null || ! empty($r['is_absent'])
        );

        return $hasMarks && empty($sheet['failed']);
    }

    /**
     * @return list<array{student_id: int, name: string, roll_no: int|string|null, class_name: ?string, gpa: float|null, student_uid: ?string}>
     */
    private function passerRows(Exam $exam, ?int $classId, GradeBook $grades): array
    {
        $students = Student::query()
            ->with(['schoolClass:id,name', 'section:id,name'])
            ->where('status', 'active')
            ->when($exam->academic_session_id, fn ($q) => $q->where('academic_session_id', $exam->academic_session_id))
            ->when($classId, fn ($q) => $q->where('school_class_id', $classId))
            ->orderBy('school_class_id')
            ->orderBy('roll_no')
            ->orderBy('name')
            ->limit(250)
            ->get();

        $rows = [];
        foreach ($students as $student) {
            try {
                $sheet = $grades->sheet($exam, $student);
            } catch (\Throwable) {
                continue;
            }

            if (! $this->sheetPassed($sheet)) {
                continue;
            }

            $rows[] = [
                'student_id' => $student->id,
                'student_uid' => $student->student_uid,
                'name' => $student->name,
                'roll_no' => $student->roll_no,
                'class_name' => trim(($student->schoolClass?->name ?? '').($student->section?->name ? ' - '.$student->section->name : '')),
                'gpa' => $sheet['gpa'],
            ];
        }

        return $rows;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function certificateStudentsForExam(
        Exam $exam,
        ?int $classId,
        Request $request,
        QrSvg $qr,
        BarcodeSvg $barcode,
        GradeBook $grades,
        bool $passedOnly = false,
    ): Collection {
        $students = Student::query()
            ->with(['schoolClass', 'section', 'academicSession', 'group'])
            ->where('status', 'active')
            ->when($exam->academic_session_id, fn ($q) => $q->where('academic_session_id', $exam->academic_session_id))
            ->when($classId, fn ($q) => $q->where('school_class_id', $classId))
            ->orderBy('school_class_id')
            ->orderBy('section_id')
            ->orderBy('roll_no')
            ->orderBy('name')
            ->limit(250)
            ->get();

        $payload = collect();
        foreach ($students as $student) {
            try {
                $sheet = $grades->sheet($exam, $student);
            } catch (\Throwable) {
                $sheet = null;
            }

            if ($passedOnly && ! $this->sheetPassed($sheet)) {
                continue;
            }

            $payload->push($this->certificateStudent($student, $request, $qr, $barcode, $sheet));
        }

        return $payload->values();
    }

    /**
     * @return array<string, mixed>
     */
    private function certificateSchool(Request $request): array
    {
        $settings = app(SiteSettings::class);
        $web = app(WebsiteSettings::class);
        $address = trim(preg_replace('/\s+/u', ' ', str_replace(["\r\n", "\n", "\r"], ', ', (string) $web->get('web_address'))));
        $addressLine = $address !== '' ? rtrim($address, '।.').'।' : '';
        $defaultBoard = (string) ($settings->get('certificate_board_en') ?: 'Rajshahi Education Board');
        $signature = $settings->url($settings->get('certificate_signature'))
            ?: $settings->url($settings->get('marksheet_signature'));
        $email = trim((string) ($settings->get('certificate_email') ?: $web->get('web_email') ?: ''));
        $website = trim((string) ($settings->get('certificate_website')
            ?: $web->get('web_website')
            ?: $web->get('web_url')
            ?: parse_url((string) config('app.url'), PHP_URL_HOST)
            ?: ''));
        $website = preg_replace('#^https?://#i', '', $website) ?: '';
        $manual = static fn (string $key): string => trim((string) $request->query($key, ''));

        return [
            'full_name' => $this->schoolName($settings, $web),
            'address_line' => $addressLine,
            'email' => $email,
            'website' => $website,
            'board' => 'রাজশাহী শিক্ষা বোর্ড',
            'board_en' => $manual('board') !== '' ? $manual('board') : $defaultBoard,
            'logo' => $settings->url($settings->get('certificate_logo')),
            'signature' => $signature,
            'verifier_signature' => $settings->url($settings->get('certificate_verifier_signature')),
            'background' => $settings->url($settings->get('certificate_background')),
            'principal_name' => (string) ($settings->get('certificate_principal_name') ?: ''),
            'principal_title' => (string) ($settings->get('certificate_principal_title') ?: 'Principal'),
            'verifier_label' => (string) ($settings->get('certificate_verifier_label') ?: "Verifier's Signature"),
            'title_bn' => $request->query('kind') === 'certificate'
                ? 'Certificate'
                : (string) ($settings->get('certificate_title_bn') ?: 'প্রশংসা পত্র'),
        ];
    }

    /**
     * @param  array{gpa: float|null, failed: bool}|null  $sheet
     * @return array<string, mixed>
     */
    private function certificateStudent(Student $student, Request $request, QrSvg $qr, BarcodeSvg $barcode, ?array $sheet = null): array
    {
        $settings = app(SiteSettings::class);
        $defaultExam = (string) ($settings->get('certificate_exam_name') ?: 'S.S.C. Examination');
        $card = $this->card($student, $qr, $barcode);
        $uid = (string) ($student->student_uid ?? $student->id);
        $card['barcode'] = $barcode->render($uid !== '' ? $uid : (string) $student->id, 2, 48);

        $sessionYear = $student->academicSession?->name
            ? (preg_replace('/\D+/', '', (string) $student->academicSession->name) ?: (string) $student->academicSession->name)
            : '';
        $manual = static fn (string $key): string => trim((string) $request->query($key, ''));

        $gpa = $manual('gpa');
        $grade = $manual('grade');
        $result = $manual('result');

        if ($sheet !== null) {
            if ($gpa === '' && isset($sheet['gpa'])) {
                $gpa = number_format((float) $sheet['gpa'], 2);
            }
            if ($result === '') {
                $result = ! empty($sheet['failed']) ? 'failed' : 'passed';
            }
        }

        return [
            ...$card,
            'father_name' => $student->father_name,
            'mother_name' => $student->mother_name,
            'gender' => (string) ($student->gender ?? ''),
            'date_of_birth' => $student->date_of_birth?->format('d/m/Y') ?: '',
            'admitted_on' => $student->admitted_on?->toDateString(),
            'session_name' => $student->academicSession?->name,
            'present_address' => $student->present_address,
            'village' => $manual('village') !== '' ? $manual('village') : (string) ($student->village ?: ''),
            'district' => $manual('district') !== '' ? $manual('district') : (string) ($student->district ?: ''),
            'serial' => $student->student_uid,
            'issue_date' => now()->format('d/m/Y'),
            'exam_year' => $manual('year') !== '' ? $manual('year') : (string) $sessionYear,
            'year' => $manual('year') !== '' ? $manual('year') : (string) $sessionYear,
            'gpa' => $gpa,
            'letter_grade' => $grade,
            'subject_code' => $manual('subject_code'),
            'reg_year' => $manual('reg_year') !== '' ? $manual('reg_year') : (string) $sessionYear,
            'exam_name' => $manual('exam_name') !== '' ? $manual('exam_name') : $defaultExam,
            'result_status' => $result !== '' ? $result : 'passed',
            'exam_roll' => $manual('exam_roll') !== ''
                ? $manual('exam_roll')
                : ($student->roll_no === null ? '' : (string) $student->roll_no),
            'registration_no' => $manual('registration_no') !== ''
                ? $manual('registration_no')
                : (string) ($student->student_uid ?: $student->birth_certificate_no ?: ''),
            'group_name' => $manual('group') !== '' ? $manual('group') : (string) ($student->group?->name ?? ''),
            'course_name' => trim((string) ($student->schoolClass?->name ?? '')),
        ];
    }

    private function students(Request $request)
    {
        if ($id = $request->query('student_id')) {
            return Student::with(['schoolClass', 'section', 'academicSession'])->whereKey($id)->get();
        }

        return Student::with(['schoolClass', 'section', 'academicSession'])
            ->where('status', 'active')
            ->when($request->query('class_id'), fn ($q, $v) => $q->where('school_class_id', $v))
            ->when($request->query('section_id'), fn ($q, $v) => $q->where('section_id', $v))
            ->orderBy('roll_no')->orderBy('name')
            ->limit(200)
            ->get();
    }

    private function card(Student $s, QrSvg $qr, ?BarcodeSvg $barcode = null): array
    {
        $class = trim((string) ($s->schoolClass?->name ?? ''));
        $section = trim((string) ($s->section?->name ?? ''));
        $classLabel = $class.($section !== '' ? ' - '.$section : '');
        if ($s->roll_no !== null && $s->roll_no !== '') {
            $classLabel = trim($classLabel.' · Roll '.$s->roll_no);
        }

        $name = trim((string) ($s->name ?: $s->name_bn));
        $uid = (string) ($s->student_uid ?? $s->id);
        $barcode ??= app(BarcodeSvg::class);

        return [
            'id' => $s->id,
            'name' => $name !== '' ? $name : '—',
            'initial' => mb_strtoupper(mb_substr($name !== '' ? $name : 'S', 0, 1)),
            'father_name' => (string) ($s->father_name ?: '—'),
            'father_phone' => (string) ($s->father_phone ?: $s->guardian_phone ?: '—'),
            'student_uid' => $uid,
            'roll_no' => $s->roll_no === null ? '' : (string) $s->roll_no,
            'class_name' => $class,
            'section_name' => $section,
            'class_label' => $classLabel !== '' ? $classLabel : 'Student',
            'blood_group' => (string) ($s->blood_group ?: '—'),
            'photo_url' => $s->photoUrl(),
            'barcode' => $barcode->render(url('/id/'.$uid), 2, 40),
            'qr' => $qr->render($uid !== '' ? $uid : (string) $s->id, 180),
        ];
    }

    private function schoolName(SiteSettings $settings, WebsiteSettings $web): string
    {
        return trim((string) $settings->get('site_name')) ?: $web->schoolName();
    }

    private function admitExamType(string $name): ?string
    {
        $name = mb_strtolower($name);

        return match (true) {
            str_contains($name, 'বার্ষিক') || str_contains($name, 'annual') || str_contains($name, 'final') => 'annual',
            str_contains($name, '২য়') || str_contains($name, '2য়') || str_contains($name, 'দ্বিতীয়') || str_contains($name, 'second') => 'second',
            str_contains($name, '১ম') || str_contains($name, '1ম') || str_contains($name, 'প্রথম') || str_contains($name, 'first') => 'first',
            str_contains($name, 'মাসিক') || str_contains($name, 'monthly') => 'monthly',
            default => null,
        };
    }
}
