<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\Student;
use App\Support\Lookups;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdmitCardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $examId = (int) $request->query('exam_id');
        $classId = (int) $request->query('class_id');
        $exam = $examId ? Exam::find($examId) : null;
        $classId = $classId ?: (int) ($exam?->school_class_id);

        $students = ($exam && $classId)
            ? Student::query()
                ->with('section:id,name')
                ->where('status', 'active')
                ->where('school_class_id', $classId)
                ->when($exam->academic_session_id, fn ($q) => $q->where('academic_session_id', $exam->academic_session_id))
                ->orderBy('roll_no')
                ->orderBy('name')
                ->get(['id', 'name', 'student_uid', 'roll_no', 'section_id'])
                ->map(fn (Student $s) => [
                    'id' => $s->id,
                    'name' => $s->name,
                    'student_uid' => $s->student_uid,
                    'roll_no' => $s->roll_no,
                    'section_name' => $s->section?->name,
                ])->values()
            : collect();

        return Inertia::render('Admin/AdmitCards/Index', [
            'filters' => [
                'exam_id' => $examId ?: '',
                'class_id' => $classId ?: '',
            ],
            'students' => $students,
            'lookups' => Lookups::many(['exams', 'classes']),
        ]);
    }
}
