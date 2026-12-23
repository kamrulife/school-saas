<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\Student;
use App\Services\GradeBook;
use App\Services\SiteSettings;
use App\Support\AcademicTranscript;
use App\Support\Lookups;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class ResultController extends Controller
{
    public function index(Request $request, GradeBook $grades): Response
    {
        $examId = (int) $request->query('exam_id');
        $classId = (int) $request->query('class_id');
        $exam = $examId ? Exam::with('academicSession:id,name')->find($examId) : null;
        $classId = $classId ?: (int) ($exam?->school_class_id);

        return Inertia::render('Admin/Results/Index', [
            'exam' => $exam ? [
                ...$exam->only(['id', 'name', 'full_marks', 'pass_marks', 'is_published', 'is_model_test']),
                'session_name' => $exam->academicSession?->name,
            ] : null,
            'filters' => ['exam_id' => $examId ?: '', 'class_id' => $classId ?: ''],
            'rows' => ($exam && $classId) ? $grades->classResults($exam, $classId) : [],
            'lookups' => Lookups::many(['exams', 'classes']),
        ]);
    }

    /** Admin picker: exam + class → print / PDF result sheet. */
    public function sheetPicker(Request $request, GradeBook $grades): Response
    {
        $examId = (int) $request->query('exam_id');
        $classId = (int) $request->query('class_id');
        $exam = $examId ? Exam::with('academicSession:id,name')->find($examId) : null;
        $classId = $classId ?: (int) ($exam?->school_class_id);

        $matrix = ($exam && $classId) ? $grades->classMarkMatrix($exam, $classId) : null;

        return Inertia::render('Admin/Results/Sheet', [
            'exam' => $exam ? [
                ...$exam->only(['id', 'name', 'full_marks', 'pass_marks', 'is_published']),
                'session_name' => $exam->academicSession?->name,
            ] : null,
            'filters' => ['exam_id' => $examId ?: '', 'class_id' => $classId ?: ''],
            'matrix' => $matrix,
            'lookups' => Lookups::many(['exams', 'classes']),
        ]);
    }

    public function sheet(Request $request, Exam $exam, GradeBook $grades, SiteSettings $site): Response
    {
        $classId = (int) ($request->query('class_id') ?: $exam->school_class_id);
        abort_unless($classId > 0, 422, 'Class is required.');

        $exam->loadMissing('academicSession:id,name');
        $matrix = $grades->classMarkMatrix($exam, $classId);

        return Inertia::render('Print/ResultSheet', [
            'school' => $this->schoolHeader($site),
            'exam' => [
                'id' => $exam->id,
                'name' => $exam->name,
                'session_name' => $exam->academicSession?->name,
                'full_marks' => $exam->full_marks,
                'pass_marks' => $exam->pass_marks,
            ],
            'class_id' => $classId,
            'matrix' => $matrix,
            'generated_at' => now()->timezone(config('app.timezone'))->format('d M Y, h:i A'),
            'pdf_url' => route('results.sheet.pdf', ['exam' => $exam->id, 'class_id' => $classId]),
        ]);
    }

    public function sheetPdf(Request $request, Exam $exam, GradeBook $grades, SiteSettings $site): SymfonyResponse
    {
        $classId = (int) ($request->query('class_id') ?: $exam->school_class_id);
        abort_unless($classId > 0, 422, 'Class is required.');

        $exam->loadMissing('academicSession:id,name');
        $matrix = $grades->classMarkMatrix($exam, $classId);
        $school = $this->schoolHeader($site);

        $font = null;
        foreach (['C:/Windows/Fonts/Nirmala.ttf', 'C:/Windows/Fonts/nirmala.ttf', '/usr/share/fonts/truetype/noto/NotoSansBengali-Regular.ttf'] as $path) {
            if (is_file($path)) {
                $font = str_replace('\\', '/', $path);
                break;
            }
        }

        $classSlug = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) ($matrix['class_name'] ?? 'class')) ?: 'class';
        $examSlug = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $exam->name) ?: 'exam';

        return Pdf::loadView('reports.result-sheet', [
            'school' => $school,
            'exam' => [
                'name' => $exam->name,
                'session_name' => $exam->academicSession?->name,
                'full_marks' => $exam->full_marks,
                'pass_marks' => $exam->pass_marks,
            ],
            'matrix' => $matrix,
            'generated_at' => now()->timezone(config('app.timezone'))->format('d M Y, h:i A'),
            'fontFile' => $font,
            'logoData' => $this->logoDataUri($school['logo'] ?? null),
        ])
            ->setPaper('a4', 'landscape')
            ->download('result-sheet-'.$classSlug.'-'.$examSlug.'.pdf');
    }

    public function merit(Request $request, Exam $exam, GradeBook $grades): Response
    {
        $classId = (int) ($request->query('class_id') ?: $exam->school_class_id);
        $exam->loadMissing('academicSession:id,name');

        return Inertia::render('Print/Merit', [
            'exam' => [
                'id' => $exam->id,
                'name' => $exam->name,
                'session_name' => $exam->academicSession?->name,
            ],
            'rows' => $grades->classResults($exam, $classId ?: null),
        ]);
    }

    public function show(Request $request, Exam $exam, Student $student, GradeBook $grades): Response
    {
        abort_unless($exam->is_published, 404);

        $student->load(['schoolClass', 'section', 'academicSession']);
        $sheet = $grades->sheet($exam, $student);

        return Inertia::render('Print/Marksheet', [
            'transcript' => AcademicTranscript::present($exam, $student, $sheet),
            'exam' => [
                'id' => $exam->id,
                'name' => $exam->name,
                'full_marks' => $exam->full_marks,
                'pass_marks' => $exam->pass_marks,
                'session_name' => $student->academicSession?->name,
            ],
            'student' => [
                'id' => $student->id,
                'name' => $student->name,
                'student_uid' => $student->student_uid,
                'roll_no' => $student->roll_no,
                'class_name' => $student->schoolClass?->name,
                'section_name' => $student->section?->name,
                'photo_url' => $student->photoUrl(),
            ],
            'rows' => $sheet['rows'],
            'gpa' => $sheet['gpa'],
            'failed' => $sheet['failed'],
            'total' => $sheet['total'],
            'full' => $sheet['full'],
        ]);
    }

    /** @return array{name:string,address:string,meta:string,logo:?string} */
    private function schoolHeader(SiteSettings $site): array
    {
        $p = $site->payload();

        return [
            'name' => (string) ($p['school_name_bn'] ?: $p['site_name'] ?: config('app.name')),
            'address' => (string) ($p['school_address'] ?? ''),
            'meta' => (string) ($p['school_meta'] ?? ''),
            'logo' => $p['favicon_url'] ?: $p['header_logo_url'] ?: null,
        ];
    }

    private function logoDataUri(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        $path = null;
        if (str_starts_with($url, '/storage/')) {
            $path = storage_path('app/public/'.ltrim(substr($url, strlen('/storage/')), '/'));
        } elseif (str_starts_with($url, '/')) {
            $path = public_path(ltrim($url, '/'));
        }

        if (! $path || ! is_file($path)) {
            return null;
        }

        $mime = mime_content_type($path) ?: 'image/png';
        $data = base64_encode((string) file_get_contents($path));

        return 'data:'.$mime.';base64,'.$data;
    }
}
