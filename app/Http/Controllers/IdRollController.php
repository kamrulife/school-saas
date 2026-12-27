<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Student;
use App\Support\Lookups;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class IdRollController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Tools/IdRoll', [
            'lookups' => Lookups::many(['classes', 'sections', 'sessions', 'students']),
        ]);
    }

    public function generate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kind' => ['required', 'in:roll,uid'],
            'mode' => ['required', 'in:class,one'],
            'school_class_id' => ['required_if:mode,class', 'nullable', 'exists:school_classes,id'],
            'section_id' => ['nullable', 'exists:sections,id'],
            'student_id' => ['required_if:mode,one', 'nullable', 'exists:students,id'],
            'start' => ['required', 'integer', 'min:1', 'max:99999'],
            'only_missing' => ['sometimes', 'boolean'],
        ], [
            'school_class_id.required_if' => 'Select a class.',
            'school_class_id.exists' => 'Selected class was not found.',
            'student_id.required_if' => 'Select a student.',
            'student_id.exists' => 'Selected student was not found.',
            'start.required' => 'Enter a start number.',
            'kind.required' => 'Choose what to generate.',
        ]);

        $onlyMissing = (bool) ($data['only_missing'] ?? false);

        $students = Student::query()
            ->when(($data['mode'] ?? '') === 'one', fn ($q) => $q->whereKey($data['student_id']))
            ->when(($data['mode'] ?? '') === 'class', function ($q) use ($data) {
                $q->where('school_class_id', $data['school_class_id'])
                    ->when($data['section_id'] ?? null, fn ($q2, $id) => $q2->where('section_id', $id));
            })
            ->when($onlyMissing && $data['kind'] === 'uid', function ($q) {
                $q->where(function ($inner) {
                    $inner->whereNull('student_uid')->orWhere('student_uid', '');
                });
            })
            ->when($onlyMissing && $data['kind'] === 'roll', fn ($q) => $q->whereNull('roll_no'))
            ->orderBy('id')
            ->get();

        if ($students->isEmpty()) {
            return back()->withErrors([
                'school_class_id' => 'No students found.',
            ]);
        }

        try {
            DB::transaction(function () use ($students, $data) {
                if ($data['kind'] === 'roll') {
                    $n = (int) $data['start'];
                    foreach ($students as $student) {
                        $student->update(['roll_no' => $n]);
                        $n++;
                    }

                    return;
                }

                $this->assignUniqueUids($students, (int) $data['start']);
            });
        } catch (UniqueConstraintViolationException) {
            return back()->withErrors([
                'start' => 'A student ID or roll conflict occurred. Please try again.',
            ]);
        }

        $label = $data['kind'] === 'roll' ? 'roll' : 'student ID';
        Activity::record(
            $request->user()->id,
            'idroll.generated',
            "Generated {$data['kind']} for {$students->count()} students"
        );

        $printQuery = ($data['mode'] ?? '') === 'one'
            ? ['student_id' => $data['student_id']]
            : array_filter([
                'class_id' => $data['school_class_id'] ?? null,
                'section_id' => $data['section_id'] ?? null,
            ]);

        return back()->with([
            'success' => "Assigned {$label} to {$students->count()} student(s). You can print ID cards now.",
            'print_url' => '/print/id-cards?'.http_build_query($printQuery),
        ]);
    }

    /**
     * Assign year+serial UIDs without unique collisions (two-phase update).
     *
     * @param  \Illuminate\Support\Collection<int, Student>  $students
     */
    private function assignUniqueUids($students, int $start): void
    {
        $year = date('y');
        $batchIds = $students->pluck('id')->all();

        // students_student_uid_unique is a global unique index across all schools/branches
        // (including soft-deleted rows), so check the raw table without global scopes.
        $taken = DB::table('students')
            ->whereNotIn('id', $batchIds)
            ->whereNotNull('student_uid')
            ->where('student_uid', '!=', '')
            ->pluck('student_uid')
            ->flip()
            ->all();

        $n = $start;
        $final = [];

        foreach ($students as $student) {
            while (true) {
                $uid = $year.str_pad((string) $n, 5, '0', STR_PAD_LEFT);
                $n++;

                if (! isset($taken[$uid])) {
                    $taken[$uid] = true;
                    $final[$student->id] = $uid;
                    break;
                }
            }
        }

        // Free current UIDs in the batch so swaps cannot collide mid-update.
        // Keep within varchar(20).
        foreach ($students as $student) {
            $tmp = 'T'.$student->id.'x'.substr(str_replace('.', '', uniqid('', true)), -6);
            $student->forceFill(['student_uid' => substr($tmp, 0, 20)])->saveQuietly();
        }

        foreach ($students as $student) {
            $student->forceFill(['student_uid' => $final[$student->id]])->save();
        }
    }
}
