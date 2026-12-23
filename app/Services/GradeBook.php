<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\Grade;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Support\Collection;

class GradeBook
{
    /** @return Collection<int, Grade> */
    public function scale(): Collection
    {
        return Grade::orderByDesc('min_percent')->get();
    }

    public function gradeFor(?float $percent): ?Grade
    {
        if ($percent === null) {
            return null;
        }

        return $this->scale()->first(fn (Grade $g) => $percent + 0.0001 >= $g->min_percent);
    }

    /** Subjects that belong to this class, plus subjects taught in every class. */
    public function subjectsFor(?int $classId): Collection
    {
        return Subject::query()
            ->where(fn ($q) => $q->whereNull('school_class_id')->orWhere('school_class_id', $classId))
            ->orderBy('name')
            ->get();
    }

    /**
     * One student's mark sheet for an exam.
     *
     * @return array{student: Student, exam: Exam, rows: list<array<string, mixed>>, gpa: float|null, failed: bool, total: float, full: float}
     */
    public function sheet(Exam $exam, Student $student): array
    {
        $subjects = $this->subjectsFor($student->school_class_id);
        $marks = $exam->marks()->where('student_id', $student->id)->get()->keyBy('subject_id');
        $rows = [];
        $points = [];
        $failed = false;
        $total = 0.0;
        $counted = 0;

        foreach ($subjects as $subject) {
            $mark = $marks->get($subject->id);
            $absent = (bool) ($mark?->is_absent);
            $fromParts = $mark && ($mark->cq !== null || $mark->mcq !== null || $mark->practical !== null)
                ? (float) $mark->cq + (float) $mark->mcq + (float) $mark->practical
                : null;
            $score = $absent ? null : ($fromParts ?? $mark?->marks);
            $percent = $score === null ? null : ($exam->full_marks > 0 ? ($score / $exam->full_marks) * 100 : 0);
            $grade = $this->gradeFor($percent);
            $pass = ! $absent && $score !== null && $score >= $exam->pass_marks;

            if ($score !== null) {
                $total += $score;
                $counted++;
            }

            if ($absent || ($score !== null && ! $pass) || ($grade && $grade->point <= 0)) {
                $failed = true;
            }

            if ($grade) {
                $points[] = $grade->point;
            }

            $rows[] = [
                'subject_id' => $subject->id,
                'subject' => $subject->name,
                'code' => $subject->code,
                'marks' => $score,
                'is_absent' => $absent,
                'percent' => $percent === null ? null : round($percent, 2),
                'grade' => $grade?->name,
                'point' => $grade?->point,
                'remark' => $grade?->remark,
                'passed' => $pass,
            ];
        }

        $gpa = $points === [] ? null : round(array_sum($points) / count($points), 2);

        return [
            'student' => $student,
            'exam' => $exam,
            'rows' => $rows,
            'gpa' => $failed ? 0.0 : $gpa,
            'failed' => $failed,
            'total' => $total,
            'full' => $counted * (float) $exam->full_marks,
        ];
    }

    /**
     * Ranked results for a class (or every class sitting this exam).
     *
     * @return list<array<string, mixed>>
     */
    public function classResults(Exam $exam, ?int $classId = null): array
    {
        $classId ??= $exam->school_class_id;

        $students = Student::query()
            ->with(['schoolClass:id,name', 'section:id,name'])
            ->where('status', 'active')
            ->when($classId, fn ($q) => $q->where('school_class_id', $classId))
            ->when($exam->academic_session_id, fn ($q) => $q->where('academic_session_id', $exam->academic_session_id))
            ->orderBy('roll_no')
            ->get();

        $rows = $students->map(function (Student $student) use ($exam) {
            $sheet = $this->sheet($exam, $student);
            $hasMarks = collect($sheet['rows'])->contains(fn ($r) => $r['marks'] !== null || $r['is_absent']);

            return [
                'student_id' => $student->id,
                'student_uid' => $student->student_uid,
                'name' => $student->name,
                'roll_no' => $student->roll_no,
                'class_name' => $student->schoolClass?->name,
                'section_name' => $student->section?->name,
                'gpa' => $sheet['gpa'],
                'failed' => $sheet['failed'],
                'total' => $sheet['total'],
                'full' => $sheet['full'],
                'has_marks' => $hasMarks,
                'passed' => $hasMarks && ! $sheet['failed'],
            ];
        })->all();

        usort($rows, function ($a, $b) {
            if ($a['has_marks'] !== $b['has_marks']) {
                return $b['has_marks'] <=> $a['has_marks'];
            }

            if ($a['failed'] !== $b['failed']) {
                return $a['failed'] <=> $b['failed'];
            }

            return ($b['gpa'] ?? -1) <=> ($a['gpa'] ?? -1) ?: ($b['total'] <=> $a['total']);
        });

        $rank = 0;
        $seen = 0;
        $last = null;

        foreach ($rows as $i => $row) {
            if (! $row['has_marks'] || $row['failed']) {
                $rows[$i]['rank'] = null;
                continue;
            }

            $seen++;
            $key = ($row['gpa'] ?? '').'|'.$row['total'];

            if ($key !== $last) {
                $rank = $seen;
                $last = $key;
            }

            $rows[$i]['rank'] = $rank;
        }

        return $rows;
    }

    /**
     * Class tabulation sheet: students × subjects + totals / GPA / rank.
     *
     * @return array{
     *     subjects: list<array{id:int,name:string,code:?string}>,
     *     rows: list<array<string,mixed>>,
     *     stats: array{total:int,appeared:int,passed:int,failed:int},
     *     class_name: ?string,
     *     full_marks: float|int|null,
     *     pass_marks: float|int|null
     * }
     */
    public function classMarkMatrix(Exam $exam, ?int $classId = null): array
    {
        $classId ??= $exam->school_class_id;
        $subjects = $this->subjectsFor($classId);
        $subjectMeta = $subjects->map(fn (Subject $s) => [
            'id' => $s->id,
            'name' => $s->name,
            'code' => $s->code,
        ])->values()->all();

        $students = Student::query()
            ->with(['schoolClass:id,name', 'section:id,name'])
            ->where('status', 'active')
            ->when($classId, fn ($q) => $q->where('school_class_id', $classId))
            ->when($exam->academic_session_id, fn ($q) => $q->where('academic_session_id', $exam->academic_session_id))
            ->orderBy('roll_no')
            ->get();

        $rows = $students->map(function (Student $student) use ($exam) {
            $sheet = $this->sheet($exam, $student);
            $hasMarks = collect($sheet['rows'])->contains(fn ($r) => $r['marks'] !== null || $r['is_absent']);
            $marksBySubject = [];
            foreach ($sheet['rows'] as $r) {
                $marksBySubject[$r['subject_id']] = [
                    'marks' => $r['marks'],
                    'grade' => $r['grade'],
                    'point' => $r['point'],
                    'is_absent' => $r['is_absent'],
                    'passed' => $r['passed'],
                ];
            }

            return [
                'student_id' => $student->id,
                'student_uid' => $student->student_uid,
                'name' => $student->name,
                'roll_no' => $student->roll_no,
                'class_name' => $student->schoolClass?->name,
                'section_name' => $student->section?->name,
                'gpa' => $sheet['gpa'],
                'failed' => $sheet['failed'],
                'total' => $sheet['total'],
                'full' => $sheet['full'],
                'has_marks' => $hasMarks,
                'passed' => $hasMarks && ! $sheet['failed'],
                'subjects' => $marksBySubject,
            ];
        })->all();

        usort($rows, function ($a, $b) {
            if ($a['has_marks'] !== $b['has_marks']) {
                return $b['has_marks'] <=> $a['has_marks'];
            }

            if ($a['failed'] !== $b['failed']) {
                return $a['failed'] <=> $b['failed'];
            }

            return ($b['gpa'] ?? -1) <=> ($a['gpa'] ?? -1) ?: ($b['total'] <=> $a['total']);
        });

        $rank = 0;
        $seen = 0;
        $last = null;

        foreach ($rows as $i => $row) {
            if (! $row['has_marks'] || $row['failed']) {
                $rows[$i]['rank'] = null;
                continue;
            }

            $seen++;
            $key = ($row['gpa'] ?? '').'|'.$row['total'];

            if ($key !== $last) {
                $rank = $seen;
                $last = $key;
            }

            $rows[$i]['rank'] = $rank;
        }

        $appeared = collect($rows)->where('has_marks', true)->count();
        $passed = collect($rows)->where('passed', true)->count();

        return [
            'subjects' => $subjectMeta,
            'rows' => $rows,
            'stats' => [
                'total' => count($rows),
                'appeared' => $appeared,
                'passed' => $passed,
                'failed' => $appeared - $passed,
            ],
            'class_name' => $classId ? SchoolClass::query()->whereKey($classId)->value('name') : null,
            'full_marks' => $exam->full_marks,
            'pass_marks' => $exam->pass_marks,
        ];
    }
}
