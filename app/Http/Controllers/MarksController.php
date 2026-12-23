<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\Student;
use App\Services\GradeBook;
use App\Support\Lookups;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MarksController extends Controller
{
    public function index(Request $request, GradeBook $grades): Response
    {
        $examId = (int) $request->query('exam_id');
        $classId = (int) $request->query('class_id');
        $subjectId = (int) $request->query('subject_id');

        $exam = $examId ? Exam::find($examId) : null;
        $classId = $classId ?: (int) ($exam?->school_class_id);

        $students = ($exam && $classId)
            ? Student::with('section:id,name')
                ->where('status', 'active')
                ->where('academic_session_id', $exam->academic_session_id)
                ->where('school_class_id', $classId)
                ->orderBy('roll_no')->orderBy('name')->get()
            : collect();

        $existing = ($exam && $subjectId)
            ? ExamMark::where('exam_id', $exam->id)->where('subject_id', $subjectId)
                ->get()->keyBy('student_id')
            : collect();

        return Inertia::render('Admin/Marks/Index', [
            'exam' => $exam ? $exam->only(['id', 'name', 'full_marks', 'pass_marks', 'school_class_id', 'is_published']) : null,
            'filters' => ['exam_id' => $examId ?: '', 'class_id' => $classId ?: '', 'subject_id' => $subjectId ?: ''],
            'subjects' => $classId ? $grades->subjectsFor($classId)->map(fn ($s) => ['id' => $s->id, 'label' => $s->name])->values() : [],
            'students' => $students->map(fn (Student $s) => [
                'id' => $s->id,
                'student_uid' => $s->student_uid,
                'name' => $s->name,
                'roll_no' => $s->roll_no,
                'section_name' => $s->section?->name,
                'marks' => $existing[$s->id]->marks ?? null,
                'cq' => $existing[$s->id]->cq ?? null,
                'mcq' => $existing[$s->id]->mcq ?? null,
                'practical' => $existing[$s->id]->practical ?? null,
                'is_absent' => (bool) ($existing[$s->id]->is_absent ?? false),
            ]),
            'lookups' => Lookups::many(['exams', 'classes']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'exam_id' => ['required', 'exists:exams,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.student_id' => ['required', 'exists:students,id'],
            'rows.*.marks' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'rows.*.cq' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'rows.*.mcq' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'rows.*.practical' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'rows.*.is_absent' => ['boolean'],
        ]);

        $exam = Exam::findOrFail($data['exam_id']);

        foreach ($data['rows'] as $row) {
            $absent = (bool) ($row['is_absent'] ?? false);
            $cq = ! isset($row['cq']) || $row['cq'] === '' || $row['cq'] === null ? null : (float) $row['cq'];
            $mcq = ! isset($row['mcq']) || $row['mcq'] === '' || $row['mcq'] === null ? null : (float) $row['mcq'];
            $practical = ! isset($row['practical']) || $row['practical'] === '' || $row['practical'] === null ? null : (float) $row['practical'];
            $marks = $absent ? null : (! isset($row['marks']) || $row['marks'] === '' || $row['marks'] === null ? null : (float) $row['marks']);
            if (! $absent && ($cq !== null || $mcq !== null || $practical !== null)) {
                $marks = (float) $cq + (float) $mcq + (float) $practical;
            }

            if ($marks !== null && $marks > $exam->full_marks) {
                return back()->withErrors(['rows' => "Marks cannot exceed {$exam->full_marks}."])->withInput();
            }

            ExamMark::updateOrCreate(
                ['exam_id' => $exam->id, 'student_id' => $row['student_id'], 'subject_id' => $data['subject_id']],
                ['marks' => $marks, 'cq' => $cq, 'mcq' => $mcq, 'practical' => $practical, 'is_absent' => $absent],
            );
        }

        Activity::record($request->user()->id, 'marks.saved', "Saved marks for {$exam->name}");

        return back()->with('success', 'Marks saved.');
    }
}
