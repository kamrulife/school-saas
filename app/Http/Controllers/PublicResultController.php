<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\Student;
use App\Services\GradeBook;
use App\Support\AcademicTranscript;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicResultController extends Controller
{
    public function __invoke(Request $request, GradeBook $grades): Response
    {
        $exams = Exam::query()->where('is_public', true)->where('is_published', true)->orderByDesc('id')->get();
        $requested = (int) $request->query('exam_id');
        $exam = $requested ? $exams->firstWhere('id', $requested) : $exams->first();
        $uid = trim((string) $request->query('uid', ''));
        $sheet = null;

        if ($exam && $exam->is_published && $uid !== '') {
            $student = Student::with(['schoolClass', 'section', 'academicSession'])->where('student_uid', $uid)->first();
            $built = $student ? $grades->sheet($exam, $student) : null;
            $hasMarks = $built && collect($built['rows'])->contains(fn ($row) => $row['marks'] !== null || $row['is_absent']);
            if ($student && $hasMarks) {
                $sheet = [
                    'name' => $student->name,
                    'uid' => $student->student_uid,
                    'class_name' => $student->schoolClass?->name,
                    'section_name' => $student->section?->name,
                    'roll_no' => $student->roll_no,
                    'gpa' => $built['gpa'],
                    'failed' => $built['failed'],
                    'total' => $built['total'],
                    'full' => $built['full'],
                    'rows' => $built['rows'],
                    'transcript' => AcademicTranscript::present($exam, $student, $built),
                ];
            }
        }

        return Inertia::render('Site/PublicResult', [
            'title' => 'পাবলিক ফলাফল',
            'exams' => $exams->map(fn (Exam $exam) => ['id' => $exam->id, 'name' => $exam->name])->values(),
            'exam_id' => $exam?->id,
            'uid' => $uid,
            'sheet' => $sheet,
        ]);
    }
}
