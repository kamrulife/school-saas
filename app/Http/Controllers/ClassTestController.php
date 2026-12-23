<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\ClassTest;
use App\Models\ClassTestMark;
use App\Models\Student;
use App\Support\Lookups;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClassTestController extends Controller
{
    public function index(Request $request): Response
    {
        $classId = (int) $request->query('class_id');
        $testId = (int) $request->query('test');

        $tests = ClassTest::with(['schoolClass:id,name', 'section:id,name', 'subject:id,name'])
            ->withCount('marks')
            ->when($classId, fn ($q) => $q->where('school_class_id', $classId))
            ->orderByDesc('test_on')
            ->orderByDesc('id')
            ->limit(150)
            ->get();

        $test = $testId ? ClassTest::with(['schoolClass:id,name', 'section:id,name', 'subject:id,name'])->find($testId) : null;
        $students = [];

        if ($test) {
            $existing = ClassTestMark::where('class_test_id', $test->id)->get()->keyBy('student_id');
            $students = Student::with('section:id,name')
                ->where('status', 'active')
                ->where('school_class_id', $test->school_class_id)
                ->when($test->section_id, fn ($q) => $q->where('section_id', $test->section_id))
                ->orderBy('roll_no')
                ->orderBy('name')
                ->get()
                ->map(fn (Student $s) => [
                    'id' => $s->id,
                    'name' => $s->name,
                    'student_uid' => $s->student_uid,
                    'roll_no' => $s->roll_no,
                    'section_name' => $s->section?->name,
                    'marks' => $existing[$s->id]->marks ?? null,
                    'is_absent' => (bool) ($existing[$s->id]->is_absent ?? false),
                ])
                ->values();
        }

        return Inertia::render('Admin/ClassTests/Index', [
            'tests' => $tests->map(fn (ClassTest $t) => [
                'id' => $t->id,
                'name' => $t->name,
                'class_name' => $t->schoolClass?->name,
                'section_name' => $t->section?->name,
                'subject_name' => $t->subject?->name,
                'school_class_id' => $t->school_class_id,
                'section_id' => $t->section_id,
                'subject_id' => $t->subject_id,
                'test_on' => $t->test_on?->toDateString(),
                'full_marks' => $t->full_marks,
                'pass_marks' => $t->pass_marks,
                'marks_count' => $t->marks_count,
            ])->values(),
            'test' => $test ? [
                'id' => $test->id,
                'name' => $test->name,
                'class_name' => $test->schoolClass?->name,
                'section_name' => $test->section?->name,
                'subject_name' => $test->subject?->name,
                'test_on' => $test->test_on?->toDateString(),
                'full_marks' => $test->full_marks,
                'pass_marks' => $test->pass_marks,
            ] : null,
            'students' => $students,
            'filters' => ['class_id' => $classId ?: '', 'test' => $testId ?: ''],
            'lookups' => Lookups::many(['classes', 'sections', 'subjects']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $test = ClassTest::create($this->validated($request) + ['created_by' => $request->user()->id]);

        Activity::record($request->user()->id, 'class_test.created', "Created class test {$test->name}");

        return redirect()->route('class-tests.index', ['test' => $test->id])->with('success', 'Class test created. Enter the marks below.');
    }

    public function update(Request $request, ClassTest $classTest): RedirectResponse
    {
        $classTest->update($this->validated($request));

        Activity::record($request->user()->id, 'class_test.updated', "Updated class test {$classTest->name}");

        return back()->with('success', 'Class test updated.');
    }

    public function destroy(Request $request, ClassTest $classTest): RedirectResponse
    {
        $name = $classTest->name;
        $classTest->delete();

        Activity::record($request->user()->id, 'class_test.deleted', "Deleted class test {$name}");

        return redirect()->route('class-tests.index')->with('success', 'Class test deleted.');
    }

    public function saveMarks(Request $request, ClassTest $classTest): RedirectResponse
    {
        $data = $request->validate([
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.student_id' => ['required', 'exists:students,id'],
            'rows.*.marks' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'rows.*.is_absent' => ['boolean'],
        ]);

        foreach ($data['rows'] as $row) {
            $absent = (bool) ($row['is_absent'] ?? false);
            $marks = $absent || $row['marks'] === '' || $row['marks'] === null ? null : (float) $row['marks'];

            if ($marks !== null && $marks > $classTest->full_marks) {
                return back()->withErrors(['rows' => "Marks cannot exceed {$classTest->full_marks}."])->withInput();
            }

            if ($marks === null && ! $absent) {
                ClassTestMark::where('class_test_id', $classTest->id)->where('student_id', $row['student_id'])->delete();
                continue;
            }

            ClassTestMark::updateOrCreate(
                ['class_test_id' => $classTest->id, 'student_id' => $row['student_id']],
                ['marks' => $marks, 'is_absent' => $absent],
            );
        }

        Activity::record($request->user()->id, 'class_test.marks', "Saved class test marks for {$classTest->name}");

        return back()->with('success', 'Class test marks saved.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'section_id' => ['nullable', 'exists:sections,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'test_on' => ['required', 'date'],
            'full_marks' => ['required', 'numeric', 'min:1', 'max:1000'],
            'pass_marks' => ['required', 'numeric', 'min:0', 'lte:full_marks'],
        ]);

        $data['section_id'] = $data['section_id'] ?: null;

        return $data;
    }
}
