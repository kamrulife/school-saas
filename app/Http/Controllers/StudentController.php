<?php

namespace App\Http\Controllers;

use App\Models\AcademicGroup;
use App\Models\AcademicSession;
use App\Models\Activity;
use App\Models\AdmissionApplication;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Shift;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\StudentLeave;
use App\Models\User;
use App\Services\ImageOptimizer;
use App\Services\SiteSettings;
use App\Services\WebsiteSettings;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rules\Password;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Student records with a 360-degree profile.
 * Admin, teacher and accountant can view; only administrators can change anything.
 */
class StudentController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'session_id' => ['nullable', 'integer'],
            'class_id' => ['nullable', 'integer'],
            'section_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(Student::STATUSES)],
        ]);

        // Default to the current session so the list is the "live" school, not history.
        $sessionId = $filters['session_id'] ?? AcademicSession::where('is_current', true)->value('id');

        $page = Student::query()
            ->with([
                'schoolClass:id,name',
                'section:id,name',
                'shift:id,name',
                'invoices:id,student_id,amount,discount,paid',
            ])
            ->when($filters['q'] ?? null, function ($q, $term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)
                    ->orWhere('name_bn', 'like', $like)
                    ->orWhere('student_uid', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('father_phone', 'like', $like)
                    ->orWhere('guardian_phone', 'like', $like)
                    ->orWhere('roll_no', is_numeric($term) ? '=' : 'like', is_numeric($term) ? (int) $term : $like));
            })
            ->when($sessionId, fn ($q, $v) => $q->where('academic_session_id', $v))
            ->when($filters['class_id'] ?? null, fn ($q, $v) => $q->where('school_class_id', $v))
            ->when($filters['section_id'] ?? null, fn ($q, $v) => $q->where('section_id', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->orderBy('school_class_id')->orderBy('section_id')->orderBy('roll_no')->orderBy('name')
            ->paginate(50)
            ->withQueryString();

        return Inertia::render('Admin/Students/Index', [
            'students' => $page->getCollection()->map(fn (Student $s) => $this->summary($s))->values(),
            'pagination' => [
                'current' => $page->currentPage(),
                'last' => $page->lastPage(),
                'total' => $page->total(),
                'prev' => $page->previousPageUrl(),
                'next' => $page->nextPageUrl(),
            ],
            'filters' => [
                'q' => $filters['q'] ?? '',
                'session_id' => $sessionId ? (int) $sessionId : '',
                'class_id' => $filters['class_id'] ?? '',
                'section_id' => $filters['section_id'] ?? '',
                'status' => $filters['status'] ?? '',
            ],
            'options' => $this->options(),
            'statuses' => Student::STATUSES,
            'canManage' => $request->user()->isAdmin(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Students/Form', [
            'student' => null,
            'defaults' => [
                'academic_session_id' => AcademicSession::where('is_current', true)->value('id') ?? '',
                'admitted_on' => date('Y-m-d'),
            ],
            'options' => $this->options(),
            ...$this->enums(),
        ]);
    }

    public function nextRoll(Request $request): JsonResponse
    {
        $classId = $request->integer('class_id');
        if ($classId <= 0) {
            return response()->json(['next_roll' => null]);
        }

        $sessionId = $request->integer('session_id');
        if ($sessionId <= 0) {
            $sessionId = (int) (AcademicSession::where('is_current', true)->value('id') ?? 0);
        }
        $sectionId = $request->filled('section_id') ? $request->integer('section_id') : null;

        return response()->json([
            'next_roll' => $this->computeNextRoll($sessionId > 0 ? $sessionId : null, $classId, $sectionId),
        ]);
    }

    public function store(Request $request, ImageOptimizer $optimizer): RedirectResponse
    {
        $data = $request->validate($this->rules());

        $student = DB::transaction(function () use ($request, $optimizer, $data) {
            if (empty($data['roll_no'])) {
                $data['roll_no'] = $this->computeNextRoll(
                    (int) $data['academic_session_id'],
                    (int) $data['school_class_id'],
                    !empty($data['section_id']) ? (int) $data['section_id'] : null
                );
            } else {
                $this->guardRoll($data);
            }

            return Student::create([
                ...collect($data)->only(Student::FIELDS)->all(),
                'photo' => $request->hasFile('photo') ? $this->storePhoto($request, $optimizer, 'photo', 'student') : null,
                'father_photo' => $request->hasFile('father_photo') ? $this->storePhoto($request, $optimizer, 'father_photo', 'father') : null,
                'mother_photo' => $request->hasFile('mother_photo') ? $this->storePhoto($request, $optimizer, 'mother_photo', 'mother') : null,
            ]);
        });

        Activity::record($request->user()->id, 'student.created', "Added student {$student->name} ({$student->student_uid})");

        return redirect()->route('students.show', $student)->with('success', "Student {$student->name} added.");
    }

    public function show(Request $request, Student $student): Response
    {
        $student->load(['academicSession', 'schoolClass', 'section', 'shift', 'documents', 'leaves.reviewer:id,name']);

        return Inertia::render('Admin/Students/Show', [
            'student' => [
                ...$student->only(Student::FIELDS),
                'id' => $student->id,
                'student_uid' => $student->student_uid,
                'photo_url' => $student->photoUrl(),
                'father_photo_url' => $student->fatherPhotoUrl(),
                'mother_photo_url' => $student->motherPhotoUrl(),
                'date_of_birth' => $student->date_of_birth?->toDateString(),
                'admitted_on' => $student->admitted_on?->toDateString(),
                'session_name' => $student->academicSession?->name,
                'class_name' => $student->schoolClass?->name,
                'section_name' => $student->section?->name,
                'shift_name' => $student->shift?->name,
                'documents' => $student->documents->map(fn (StudentDocument $d) => [
                    'id' => $d->id,
                    'type' => $d->type,
                    'title' => $d->title,
                    'mime' => $d->mime,
                    'size' => $d->size,
                    'created_at' => $d->created_at?->toIso8601String(),
                ]),
                'leaves' => $student->leaves->sortByDesc('id')->values()->map(fn (StudentLeave $l) => [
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
                    'attachment_url' => $l->attachmentUrl(),
                    'reviewed_by' => $l->reviewer?->name,
                    'applied_on' => $l->created_at?->toDateString(),
                ]),
                'has_student_login' => (bool) $student->user_id,
                'has_parent_login' => (bool) $student->parent_user_id,
            ],
            'documentTypes' => StudentDocument::TYPES,
            'leaveTypes' => StudentLeave::TYPES,
            'canManage' => $request->user()->isAdmin(),
        ]);
    }

    public function printFile(Request $request, Student $student): View
    {
        return view('students.file', $this->studentFileData($student, false, $request->boolean('autoprint')));
    }

    public function downloadFile(Student $student): SymfonyResponse
    {
        $data = $this->studentFileData($student, true, false);

        return Pdf::loadView('students.file', $data)
            ->setPaper('a4')
            ->download('student-file-'.($student->student_uid ?: $student->id).'.pdf');
    }

    private function studentFileData(Student $student, bool $pdf, bool $autoprint): array
    {
        $student->loadMissing(['academicSession', 'schoolClass', 'section', 'shift', 'group']);

        $settings = app(SiteSettings::class);
        $website = app(WebsiteSettings::class);
        $schoolBn = $website->schoolName();
        $schoolEn = trim((string) ($settings->get('site_name') ?: ''));
        if ($schoolEn === $schoolBn) {
            $schoolEn = '';
        }

        $logoFile = $settings->get('header_logo') ?: $settings->get('favicon');
        $watermarkFile = $settings->get('admission_watermark') ?: $settings->get('marksheet_watermark');

        return [
            'student' => $student,
            'siteName' => $schoolBn ?: ($schoolEn ?: config('app.name')),
            'siteNameEn' => $schoolEn,
            'address' => trim((string) preg_replace('/\s+/u', ' ', (string) $website->get('web_address'))),
            'eiin' => trim((string) $website->get('web_eiin')),
            'phone' => trim((string) $website->get('web_phone')),
            'logo' => $this->settingImage($settings, $logoFile, $pdf),
            'watermark' => $this->settingImage($settings, $watermarkFile, $pdf),
            'photo' => $this->studentPhotoSrc($student->photo, $pdf),
            'father_photo' => $this->studentPhotoSrc($student->father_photo, $pdf)
                ?? $this->admissionParentPhotoSrc($student, 'father_photo', $pdf),
            'mother_photo' => $this->studentPhotoSrc($student->mother_photo, $pdf)
                ?? $this->admissionParentPhotoSrc($student, 'mother_photo', $pdf),
            'pdf' => $pdf,
            'autoprint' => $autoprint,
        ];
    }

    private function studentPhotoSrc(?string $file, bool $pdf): ?string
    {
        if (! $file || ! Storage::disk('students')->exists($file)) {
            return null;
        }

        return $pdf ? Storage::disk('students')->path($file) : Storage::disk('students')->url($file);
    }

    private function admissionParentPhotoSrc(Student $student, string $field, bool $pdf): ?string
    {
        $application = AdmissionApplication::query()
            ->where('student_id', $student->id)
            ->whereNotNull($field)
            ->latest('id')
            ->first();

        $file = $application?->{$field};
        if (! $file || ! Storage::disk('admissions')->exists($file)) {
            return null;
        }

        return $pdf ? Storage::disk('admissions')->path($file) : Storage::disk('admissions')->url($file);
    }

    private function settingImage(SiteSettings $settings, ?string $file, bool $pdf): ?string
    {
        if (! $file || ! $settings->disk()->exists($file)) {
            return null;
        }

        return $pdf ? $settings->disk()->path($file) : $settings->url($file);
    }

    public function edit(Student $student): Response
    {
        return Inertia::render('Admin/Students/Form', [
            'student' => [
                ...$student->only(Student::FIELDS),
                'id' => $student->id,
                'student_uid' => $student->student_uid,
                'photo_url' => $student->photoUrl(),
                'father_photo_url' => $student->fatherPhotoUrl(),
                'mother_photo_url' => $student->motherPhotoUrl(),
                'date_of_birth' => $student->date_of_birth?->toDateString(),
                'admitted_on' => $student->admitted_on?->toDateString(),
            ],
            'defaults' => [],
            'options' => $this->options(),
            ...$this->enums(),
        ]);
    }

    public function update(Request $request, Student $student, ImageOptimizer $optimizer): RedirectResponse
    {
        $data = $request->validate($this->rules());
        $this->guardRoll($data, $student);

        $attributes = collect($data)->only(Student::FIELDS)->all();

        foreach (['photo' => 'student', 'father_photo' => 'father', 'mother_photo' => 'mother'] as $field => $prefix) {
            if ($request->hasFile($field)) {
                $this->deletePhotoField($student, $field);
                $attributes[$field] = $this->storePhoto($request, $optimizer, $field, $prefix);
            } elseif ($request->boolean('remove_'.$field)) {
                $this->deletePhotoField($student, $field);
                $attributes[$field] = null;
            }
        }

        $student->update($attributes);

        Activity::record($request->user()->id, 'student.updated', "Updated student {$student->name} ({$student->student_uid})");

        return redirect()->route('students.show', $student)->with('success', 'Student updated.');
    }

    public function destroy(Request $request, Student $student): RedirectResponse
    {
        $name = "{$student->name} ({$student->student_uid})";

        foreach ($student->documents as $document) {
            Storage::disk('local')->delete($document->path);
        }
        $this->deleteAllPhotos($student);
        $student->delete();

        Activity::record($request->user()->id, 'student.deleted', "Deleted student {$name}");

        return redirect()->route('students.index')->with('success', "{$name} was deleted.");
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer', 'exists:students,id'],
        ]);

        $students = Student::query()->with('documents')->whereIn('id', $data['ids'])->get();

        foreach ($students as $student) {
            foreach ($student->documents as $document) {
                Storage::disk('local')->delete($document->path);
            }
            $this->deleteAllPhotos($student);
            $student->delete();
        }

        Activity::record($request->user()->id, 'student.bulk_deleted', 'Deleted '.$students->count().' students');

        return redirect()->route('students.index')->with('success', $students->count().' student'.($students->count() === 1 ? '' : 's').' deleted.');
    }

    public function bulkAdmissionSample(): SymfonyResponse
    {
        $options = $this->options();
        $sessionName = $options['sessions']->firstWhere('is_current', true)?->name
            ?? $options['sessions']->first()?->name
            ?? '2026';
        $firstClass = $options['classes']->first();
        $className = $firstClass?->name ?? 'Class 6';
        $sectionName = $firstClass
            ? ($options['sections']->firstWhere('school_class_id', $firstClass->id)?->name ?? 'A')
            : 'A';
        $shiftName = $options['shifts']->first()?->name ?? '';
        $groupName = $options['groups']->first()?->name ?? '';

        $headers = [
            'name*', 'name_bn', 'gender*', 'date_of_birth*', 'blood_group', 'religion',
            'birth_certificate_no', 'phone', 'email', 'present_address', 'permanent_address',
            'father_name', 'father_phone', 'mother_name', 'mother_phone',
            'guardian_name', 'guardian_relation', 'guardian_phone',
            'emergency_name', 'emergency_relation', 'emergency_phone*',
            'session_name*', 'class_name*', 'section_name', 'shift_name', 'group_name',
            'roll_no', 'admitted_on', 'status',
        ];

        $rows = [
            [
                'Ariful Islam', 'আরিফুল ইসলাম', 'male', '2013-05-14', 'B+', 'Islam',
                '20131234567890123', '01711000001', 'ariful.student@example.com', 'Mirpur 10, Dhaka', 'Mirpur 10, Dhaka',
                'Kamrul Islam', '01711000002', 'Rokeya Begum', '01711000003',
                'Kamrul Islam', 'Father', '01711000002',
                'Kamrul Islam', 'Father', '01711000002',
                $sessionName, $className, $sectionName, $shiftName, $groupName,
                '1', date('Y-m-d'), 'active',
            ],
            [
                'Nusrat Jahan', 'নুসরাত জাহান', 'female', '2013-08-22', 'O+', 'Islam',
                '20139876543210987', '01811000001', 'nusrat.student@example.com', 'Dhanmondi, Dhaka', 'Dhanmondi, Dhaka',
                'Mahmudul Hasan', '01811000002', 'Salma Akter', '01811000003',
                'Mahmudul Hasan', 'Father', '01811000002',
                'Mahmudul Hasan', 'Father', '01811000002',
                $sessionName, $className, $sectionName, $shiftName, $groupName,
                '2', date('Y-m-d'), 'active',
            ],
        ];

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, $headers);
        foreach ($rows as $row) {
            fputcsv($stream, $row);
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="student-bulk-admission-sample.csv"',
        ]);
    }

    public function bulkAdmission(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $path = $request->file('file')->getRealPath();
        $handle = fopen($path, 'r');
        if ($handle === false) {
            return response()->json([
                'message' => 'Unable to read the uploaded CSV file.',
                'errors' => [['line' => 1, 'column' => 'file', 'message' => 'Unable to read the uploaded CSV file.']],
            ], 422);
        }

        $rawHeaders = fgetcsv($handle);
        if ($rawHeaders === false || $rawHeaders === [null]) {
            fclose($handle);
            return response()->json([
                'message' => 'CSV file is empty.',
                'errors' => [['line' => 1, 'column' => 'file', 'message' => 'CSV file is empty or missing header row.']],
            ], 422);
        }

        $rawHeaders[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $rawHeaders[0]);
        $headers = array_map(fn ($h) => rtrim(strtolower(trim((string) $h)), " \t*"), $rawHeaders);

        $errors = [];
        $requiredHeaders = ['name', 'gender', 'date_of_birth', 'emergency_phone', 'session_name', 'class_name'];
        foreach ($requiredHeaders as $reqHeader) {
            if (!in_array($reqHeader, $headers, true)) {
                $errors[] = [
                    'line' => 1,
                    'column' => $reqHeader,
                    'message' => "Missing required column '{$reqHeader}'.",
                ];
            }
        }

        if (!empty($errors)) {
            fclose($handle);
            return response()->json([
                'message' => 'CSV header validation failed. No students were imported.',
                'errors' => $errors,
            ], 422);
        }

        $sessions = AcademicSession::get(['id', 'name'])->keyBy(fn ($s) => strtolower(trim($s->name)));
        $classes = SchoolClass::get(['id', 'name'])->keyBy(fn ($c) => strtolower(trim($c->name)));
        $sectionsByClass = Section::get(['id', 'name', 'school_class_id'])
            ->groupBy('school_class_id')
            ->map(fn ($group) => $group->keyBy(fn ($s) => strtolower(trim($s->name))));
        $shifts = Shift::get(['id', 'name'])->keyBy(fn ($s) => strtolower(trim($s->name)));
        $groups = AcademicGroup::get(['id', 'name'])->keyBy(fn ($g) => strtolower(trim($g->name)));

        $existingPhones = Student::withoutGlobalScopes()
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->pluck('phone')
            ->map(fn ($p) => trim((string) $p))
            ->flip()
            ->all();

        $existingEmails = array_flip(array_unique(array_merge(
            Student::withoutGlobalScopes()->whereNotNull('email')->where('email', '!=', '')->pluck('email')->map(fn ($e) => strtolower(trim((string) $e)))->all(),
            User::withoutGlobalScopes()->whereNotNull('email')->where('email', '!=', '')->pluck('email')->map(fn ($e) => strtolower(trim((string) $e)))->all()
        )));

        $seenPhones = [];
        $seenEmails = [];
        $seenRolls = [];
        $preparedRows = [];
        $lineNumber = 1;
        $phoneRegex = '/^[0-9+\-\s]{6,20}$/';

        while (($rawRow = fgetcsv($handle)) !== false) {
            $lineNumber++;
            if ($rawRow === [null] || count(array_filter($rawRow, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $row = [];
            foreach ($headers as $idx => $col) {
                if ($col !== '') {
                    $row[$col] = isset($rawRow[$idx]) ? trim((string) $rawRow[$idx]) : '';
                }
            }

            $rowErrors = [];
            $addError = function (string $col, string $msg) use (&$rowErrors, $lineNumber) {
                $rowErrors[] = ['line' => $lineNumber, 'column' => $col, 'message' => $msg];
            };

            $name = $row['name'] ?? '';
            if ($name === '') {
                $addError('name', 'Name is required.');
            } elseif (mb_strlen($name) > 120) {
                $addError('name', 'Name must not exceed 120 characters.');
            }

            $genderRaw = strtolower($row['gender'] ?? '');
            $genderMap = collect(Student::GENDERS)->mapWithKeys(fn ($g) => [strtolower($g) => $g]);
            $gender = $genderMap->get($genderRaw);
            if ($genderRaw === '') {
                $addError('gender', 'Gender is required.');
            } elseif (!$gender) {
                $addError('gender', 'Invalid gender. Allowed: ' . implode(', ', Student::GENDERS) . '.');
            }

            $dobRaw = $row['date_of_birth'] ?? '';
            $dob = null;
            if ($dobRaw === '') {
                $addError('date_of_birth', 'Date of birth is required.');
            } else {
                $ts = strtotime($dobRaw);
                if ($ts === false || $ts >= strtotime('today')) {
                    $addError('date_of_birth', 'Date of birth must be a valid date before today (e.g. YYYY-MM-DD).');
                } else {
                    $dob = date('Y-m-d', $ts);
                }
            }

            $bloodGroup = $row['blood_group'] ?? '';
            if ($bloodGroup !== '' && !in_array($bloodGroup, Student::BLOOD_GROUPS, true)) {
                $addError('blood_group', 'Invalid blood group. Allowed: ' . implode(', ', Student::BLOOD_GROUPS) . '.');
            }

            $phone = $row['phone'] ?? '';
            if ($phone !== '') {
                if (!preg_match($phoneRegex, $phone)) {
                    $addError('phone', 'Invalid phone format (6-20 digits, +, -, space).');
                } elseif (isset($existingPhones[$phone])) {
                    $addError('phone', "Phone '{$phone}' already exists in the system.");
                } elseif (isset($seenPhones[$phone])) {
                    $addError('phone', "Duplicate phone '{$phone}' found in CSV (also on line {$seenPhones[$phone]}).");
                } else {
                    $seenPhones[$phone] = $lineNumber;
                }
            }

            $email = strtolower($row['email'] ?? '');
            if ($email !== '') {
                if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) {
                    $addError('email', 'Invalid email address.');
                } elseif (isset($existingEmails[$email])) {
                    $addError('email', "Email '{$email}' already exists in the system.");
                } elseif (isset($seenEmails[$email])) {
                    $addError('email', "Duplicate email '{$email}' found in CSV (also on line {$seenEmails[$email]}).");
                } else {
                    $seenEmails[$email] = $lineNumber;
                }
            }

            $emergencyPhone = $row['emergency_phone'] ?? '';
            if ($emergencyPhone === '') {
                $addError('emergency_phone', 'Emergency phone is required.');
            } elseif (!preg_match($phoneRegex, $emergencyPhone)) {
                $addError('emergency_phone', 'Invalid emergency phone format.');
            }

            foreach (['father_phone', 'mother_phone', 'guardian_phone'] as $pCol) {
                $pVal = $row[$pCol] ?? '';
                if ($pVal !== '' && !preg_match($phoneRegex, $pVal)) {
                    $addError($pCol, "Invalid {$pCol} format.");
                }
            }

            $sessionName = strtolower($row['session_name'] ?? '');
            $session = $sessionName !== '' ? $sessions->get($sessionName) : null;
            if ($sessionName === '') {
                $addError('session_name', 'Session name is required.');
            } elseif (!$session) {
                $addError('session_name', "Session '{$row['session_name']}' not found.");
            }

            $className = strtolower($row['class_name'] ?? '');
            $schoolClass = $className !== '' ? $classes->get($className) : null;
            if ($className === '') {
                $addError('class_name', 'Class name is required.');
            } elseif (!$schoolClass) {
                $addError('class_name', "Class '{$row['class_name']}' not found.");
            }

            $sectionName = strtolower($row['section_name'] ?? '');
            $section = null;
            if ($sectionName !== '') {
                if ($schoolClass) {
                    $section = $sectionsByClass->get($schoolClass->id)?->get($sectionName);
                    if (!$section) {
                        $addError('section_name', "Section '{$row['section_name']}' not found for class '{$row['class_name']}'.");
                    }
                }
            }

            $shiftName = strtolower($row['shift_name'] ?? '');
            $shift = null;
            if ($shiftName !== '') {
                $shift = $shifts->get($shiftName);
                if (!$shift) {
                    $addError('shift_name', "Shift '{$row['shift_name']}' not found.");
                }
            }

            $groupName = strtolower($row['group_name'] ?? '');
            $group = null;
            if ($groupName !== '') {
                $group = $groups->get($groupName);
                if (!$group) {
                    $addError('group_name', "Group '{$row['group_name']}' not found.");
                }
            }

            $rollRaw = $row['roll_no'] ?? '';
            $rollNo = null;
            if ($rollRaw !== '') {
                if (!ctype_digit($rollRaw) || (int) $rollRaw < 1 || (int) $rollRaw > 99999) {
                    $addError('roll_no', 'Roll number must be an integer between 1 and 99999.');
                } else {
                    $rollNo = (int) $rollRaw;
                    if ($session && $schoolClass) {
                        $rollKey = "{$session->id}|{$schoolClass->id}|" . ($section?->id ?? 'null') . "|{$rollNo}";
                        if (isset($seenRolls[$rollKey])) {
                            $addError('roll_no', "Duplicate roll number '{$rollNo}' in CSV (also on line {$seenRolls[$rollKey]}).");
                        } else {
                            $rollExists = Student::query()
                                ->where('academic_session_id', $session->id)
                                ->where('school_class_id', $schoolClass->id)
                                ->where('section_id', $section?->id)
                                ->where('roll_no', $rollNo)
                                ->exists();
                            if ($rollExists) {
                                $addError('roll_no', "Roll number '{$rollNo}' is already used in that class and section.");
                            } else {
                                $seenRolls[$rollKey] = $lineNumber;
                            }
                        }
                    }
                }
            }

            $admittedOnRaw = $row['admitted_on'] ?? '';
            $admittedOn = null;
            if ($admittedOnRaw !== '') {
                $ts = strtotime($admittedOnRaw);
                if ($ts === false) {
                    $addError('admitted_on', 'Invalid admitted_on date.');
                } else {
                    $admittedOn = date('Y-m-d', $ts);
                }
            }

            $statusRaw = strtolower($row['status'] ?? '');
            $statusMap = collect(Student::STATUSES)->mapWithKeys(fn ($s) => [strtolower($s) => $s]);
            $status = $statusRaw === '' ? 'active' : $statusMap->get($statusRaw);
            if (!$status) {
                $addError('status', 'Invalid status. Allowed: ' . implode(', ', Student::STATUSES) . '.');
            }

            if (!empty($rowErrors)) {
                array_push($errors, ...$rowErrors);
                continue;
            }

            $preparedRows[] = [
                'name' => $name,
                'name_bn' => ($row['name_bn'] ?? '') !== '' ? $row['name_bn'] : null,
                'gender' => $gender,
                'date_of_birth' => $dob,
                'blood_group' => $bloodGroup !== '' ? $bloodGroup : null,
                'religion' => ($row['religion'] ?? '') !== '' ? $row['religion'] : null,
                'birth_certificate_no' => ($row['birth_certificate_no'] ?? '') !== '' ? $row['birth_certificate_no'] : null,
                'phone' => $phone !== '' ? $phone : null,
                'email' => $email !== '' ? $email : null,
                'present_address' => ($row['present_address'] ?? '') !== '' ? $row['present_address'] : null,
                'permanent_address' => ($row['permanent_address'] ?? '') !== '' ? $row['permanent_address'] : null,
                'father_name' => ($row['father_name'] ?? '') !== '' ? $row['father_name'] : null,
                'father_phone' => ($row['father_phone'] ?? '') !== '' ? $row['father_phone'] : null,
                'mother_name' => ($row['mother_name'] ?? '') !== '' ? $row['mother_name'] : null,
                'mother_phone' => ($row['mother_phone'] ?? '') !== '' ? $row['mother_phone'] : null,
                'guardian_name' => ($row['guardian_name'] ?? '') !== '' ? $row['guardian_name'] : null,
                'guardian_relation' => ($row['guardian_relation'] ?? '') !== '' ? $row['guardian_relation'] : null,
                'guardian_phone' => ($row['guardian_phone'] ?? '') !== '' ? $row['guardian_phone'] : null,
                'emergency_name' => ($row['emergency_name'] ?? '') !== '' ? $row['emergency_name'] : null,
                'emergency_relation' => ($row['emergency_relation'] ?? '') !== '' ? $row['emergency_relation'] : null,
                'emergency_phone' => $emergencyPhone,
                'academic_session_id' => $session->id,
                'school_class_id' => $schoolClass->id,
                'section_id' => $section?->id,
                'shift_id' => $shift?->id,
                'group_id' => $group?->id,
                'roll_no' => $rollNo,
                'admitted_on' => $admittedOn ?? date('Y-m-d'),
                'status' => $status,
            ];
        }

        fclose($handle);

        if (empty($preparedRows) && empty($errors)) {
            return response()->json([
                'message' => 'CSV file has no data rows.',
                'errors' => [['line' => 1, 'column' => 'file', 'message' => 'CSV file has no data rows.']],
            ], 422);
        }

        if (!empty($errors)) {
            return response()->json([
                'message' => 'Validation failed. No students were imported.',
                'errors' => $errors,
            ], 422);
        }

        DB::transaction(function () use ($preparedRows, $request) {
            foreach ($preparedRows as $payload) {
                Student::create($payload);
            }
            Activity::record($request->user()->id, 'student.bulk_imported', 'Bulk imported ' . count($preparedRows) . ' students');
        });

        return response()->json([
            'message' => count($preparedRows) . ' students imported successfully.',
            'imported' => count($preparedRows),
        ]);
    }

    /** Create a student or parent portal login linked to this record. */
    public function createPortal(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate([
            'kind' => ['required', 'in:student,parent'],
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = User::create([
            'name' => $data['name'] ?: ($data['kind'] === 'student'
                ? $student->name
                : ($student->father_name ?: $student->name.' Guardian')),
            'email' => $data['email'],
            'username' => StudentLoginController::freeUsername($student, $data['kind']),
            'password' => $data['password'],
            'portal_password' => $data['password'],
            'role' => $data['kind'],
        ]);

        $student->update($data['kind'] === 'student' ? ['user_id' => $user->id] : ['parent_user_id' => $user->id]);

        Activity::record($request->user()->id, 'portal.created', "Created {$data['kind']} login for {$student->name}");

        return back()->with('success', ucfirst($data['kind']).' portal login created.');
    }

    /* ------------------------------------------------------------------ */

    private function rules(): array
    {
        $nid = ['nullable', 'string', 'regex:/^(\d{10}|\d{13}|\d{17})$/'];
        $phone = ['nullable', 'string', 'regex:/^[0-9+\-\s]{6,20}$/'];

        return [
            'name' => ['required', 'string', 'max:120'],
            'name_bn' => ['nullable', 'string', 'max:120'],
            'photo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'remove_photo' => ['boolean'],
            'father_photo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'remove_father_photo' => ['boolean'],
            'mother_photo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'remove_mother_photo' => ['boolean'],
            'gender' => ['required', Rule::in(Student::GENDERS)],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'blood_group' => ['nullable', Rule::in(Student::BLOOD_GROUPS)],
            'religion' => ['nullable', 'string', 'max:30'],
            'birth_certificate_no' => ['nullable', 'string', 'max:30'],
            'phone' => $phone,
            'email' => ['nullable', 'email', 'max:255'],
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

            'academic_session_id' => ['required', 'exists:academic_sessions,id'],
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'section_id' => ['nullable', Rule::exists('sections', 'id')->where('school_class_id', request('school_class_id'))],
            'shift_id' => ['nullable', 'exists:shifts,id'],
            'group_id' => ['nullable', 'exists:academic_groups,id'],
            'roll_no' => ['nullable', 'integer', 'min:1', 'max:99999'],
            'admitted_on' => ['nullable', 'date'],
            'card_expires_on' => ['nullable', 'date'],
            'zk_user_id' => ['nullable', 'string', 'max:40', Rule::unique('students', 'zk_user_id')->ignore(request()->route('student'))],
            'status' => ['required', Rule::in(Student::STATUSES)],
        ];
    }

    private function computeNextRoll(?int $sessionId, int $classId, ?int $sectionId): int
    {
        $max = (int) (Student::query()
            ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
            ->where('school_class_id', $classId)
            ->where('section_id', $sectionId)
            ->selectRaw('MAX(CAST(roll_no AS UNSIGNED)) as max_roll')
            ->value('max_roll') ?? 0);

        return $max + 1;
    }

    /** A roll number is unique within a session + class + section. */
    private function guardRoll(array $data, ?Student $ignore = null): void
    {
        if (empty($data['roll_no'])) {
            return;
        }

        $taken = Student::query()
            ->where('academic_session_id', $data['academic_session_id'])
            ->where('school_class_id', $data['school_class_id'])
            ->where('section_id', $data['section_id'] ?? null)
            ->where('roll_no', $data['roll_no'])
            ->when($ignore, fn ($q) => $q->whereKeyNot($ignore->id))
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages(['roll_no' => 'This roll number is already used in that class and section.']);
        }
    }

    private function storePhoto(Request $request, ImageOptimizer $optimizer, string $field = 'photo', string $prefix = 'student'): string
    {
        try {
            $contents = $optimizer->toWebp($request->file($field), 200 * 1024, 512, square: true);
        } catch (RuntimeException) {
            throw ValidationException::withMessages([$field => 'This image could not be processed. Try a different file.']);
        }

        $name = $prefix.'-'.bin2hex(random_bytes(8)).'.webp';
        Storage::disk('students')->put($name, $contents);

        return $name;
    }

    private function deletePhotoField(Student $student, string $field): void
    {
        if ($student->{$field}) {
            Storage::disk('students')->delete($student->{$field});
        }
    }

    private function deleteAllPhotos(Student $student): void
    {
        foreach (['photo', 'father_photo', 'mother_photo'] as $field) {
            $this->deletePhotoField($student, $field);
        }
    }

    private function summary(Student $s): array
    {
        $net = $s->relationLoaded('invoices')
            ? (float) $s->invoices->sum(fn ($i) => max(0, $i->amount - $i->discount))
            : 0;
        $paid = $s->relationLoaded('invoices') ? (float) $s->invoices->sum('paid') : 0;

        return [
            'id' => $s->id,
            'student_uid' => $s->student_uid,
            'name' => $s->name,
            'name_bn' => $s->name_bn,
            'photo_url' => $s->photoUrl(),
            'gender' => $s->gender,
            'class_name' => $s->schoolClass?->name,
            'section_name' => $s->section?->name,
            'shift_name' => $s->shift?->name,
            'roll_no' => $s->roll_no,
            'age' => $s->date_of_birth?->age,
            'guardian_name' => $s->guardian_name ?: $s->father_name,
            'fees_percent' => $net > 0 ? (int) round(min(100, ($paid / $net) * 100)) : 0,
            'phone' => $s->father_phone ?: ($s->guardian_phone ?: $s->phone),
            'status' => $s->status,
        ];
    }

    private function options(): array
    {
        return [
            'sessions' => AcademicSession::orderByDesc('name')->get(['id', 'name', 'is_current']),
            'classes' => SchoolClass::orderBy('position')->orderBy('name')->get(['id', 'name']),
            'sections' => Section::orderBy('name')->get(['id', 'name', 'school_class_id']),
            'shifts' => Shift::orderBy('name')->get(['id', 'name']),
            'groups' => AcademicGroup::orderBy('position')->orderBy('name')->get(['id', 'name']),
        ];
    }

    private function enums(): array
    {
        return [
            'genders' => Student::GENDERS,
            'bloodGroups' => Student::BLOOD_GROUPS,
            'statuses' => Student::STATUSES,
        ];
    }
}
