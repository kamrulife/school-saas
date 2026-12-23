<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\Activity;
use App\Models\Exam;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentPromotion;
use App\Services\GradeBook;
use App\Support\Lookups;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PromotionController extends Controller
{
    public function index(Request $request, GradeBook $grades): Response
    {
        $fromSession = (int) ($request->query('from_session_id') ?: AcademicSession::where('is_current', true)->value('id'));
        $fromClass = (int) $request->query('from_class_id');
        $examId = (int) $request->query('exam_id');

        $students = $fromClass
            ? Student::with(['section:id,name'])
                ->where('status', 'active')
                ->where('academic_session_id', $fromSession ?: null)
                ->where('school_class_id', $fromClass)
                ->orderBy('roll_no')->orderBy('name')->get()
            : collect();

        $results = ($examId && $fromClass)
            ? collect($grades->classResults(Exam::findOrFail($examId), $fromClass))->keyBy('student_id')
            : collect();

        $current = SchoolClass::find($fromClass);
        $next = $current
            ? SchoolClass::where('position', '>', $current->position)->orderBy('position')->first()
            : null;

        return Inertia::render('Admin/Promotions/Index', [
            'students' => $students->map(fn (Student $s) => [
                'id' => $s->id,
                'student_uid' => $s->student_uid,
                'name' => $s->name,
                'roll_no' => $s->roll_no,
                'section_name' => $s->section?->name,
                'section_id' => $s->section_id,
                'gpa' => $results[$s->id]['gpa'] ?? null,
                'passed' => $results[$s->id]['passed'] ?? null,
                'failed' => $results[$s->id]['failed'] ?? null,
            ]),
            'filters' => [
                'from_session_id' => $fromSession ?: '',
                'from_class_id' => $fromClass ?: '',
                'exam_id' => $examId ?: '',
            ],
            'lookups' => Lookups::many(['sessions', 'classes', 'sections', 'exams']),
            'suggested' => [
                'to_class_id' => $next?->id,
                'to_session_id' => $fromSession,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'exists:students,id'],
            'to_session_id' => ['required', 'exists:academic_sessions,id'],
            'to_class_id' => ['required', 'exists:school_classes,id'],
            'to_section_id' => ['nullable', Rule::exists('sections', 'id')->where('school_class_id', $request->input('to_class_id'))],
        ]);

        $count = 0;

        foreach (Student::whereIn('id', $data['student_ids'])->get() as $student) {
            StudentPromotion::create([
                'student_id' => $student->id,
                'from_session_id' => $student->academic_session_id,
                'from_class_id' => $student->school_class_id,
                'from_section_id' => $student->section_id,
                'from_roll' => $student->roll_no,
                'to_session_id' => $data['to_session_id'],
                'to_class_id' => $data['to_class_id'],
                'to_section_id' => $data['to_section_id'] ?? null,
                'promoted_by' => $request->user()->id,
            ]);

            $student->update([
                'academic_session_id' => $data['to_session_id'],
                'school_class_id' => $data['to_class_id'],
                'section_id' => $data['to_section_id'] ?? null,
                'roll_no' => null,
            ]);

            $count++;
        }

        Activity::record($request->user()->id, 'students.promoted', "Promoted {$count} student(s)");

        return back()->with('success', "{$count} student(s) promoted.");
    }
}
