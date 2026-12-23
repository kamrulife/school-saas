<?php

namespace App\Services;

use App\Models\ClassFee;
use App\Models\Exam;
use App\Models\FeeHead;
use App\Models\Invoice;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Support\Serial;
use Illuminate\Support\Facades\DB;

/** Adds the class exam fee when a real exam is created. Class tests and online exams are not billed. */
class ExamFeeService
{
    public function charge(Exam $exam, ?int $userId): int
    {
        if ($exam->exam_kind === 'class_test') {
            return 0;
        }

        $heads = FeeHead::where('frequency', 'exam')->orderBy('name')->get();
        if ($heads->isEmpty()) {
            return 0;
        }

        $classIds = $exam->school_class_id
            ? collect([(int) $exam->school_class_id])
            : SchoolClass::orderBy('position')->orderBy('name')->pluck('id');

        $created = 0;
        $dueOn = $exam->starts_on?->toDateString() ?? now()->toDateString();
        $period = 'exam-'.$exam->id;

        DB::transaction(function () use ($exam, $heads, $classIds, $userId, $dueOn, $period, &$created) {
            foreach ($heads as $head) {
                foreach ($classIds as $classId) {
                    $saved = ClassFee::where('school_class_id', $classId)->where('fee_head_id', $head->id)->first();
                    $amount = round((float) ($saved->amount ?? $head->amount), 2);
                    if ($amount <= 0) {
                        continue;
                    }

                    $students = Student::where('status', 'active')->where('school_class_id', $classId)->get();
                    $title = mb_substr($head->name.' · '.$exam->name, 0, 120);

                    foreach ($students as $student) {
                        $exists = Invoice::where('student_id', $student->id)
                            ->where('fee_head_id', $head->id)
                            ->where('period', $period)
                            ->exists();
                        if ($exists) {
                            continue;
                        }

                        Invoice::create([
                            'invoice_no' => Serial::next('invoices', 'invoice_no', 'INV-'.date('Y').'-'),
                            'student_id' => $student->id,
                            'fee_head_id' => $head->id,
                            'title' => $title,
                            'period' => $period,
                            'amount' => $amount,
                            'discount' => 0,
                            'paid' => 0,
                            'due_on' => $dueOn,
                            'status' => 'unpaid',
                            'created_by' => $userId,
                        ]);
                        $created++;
                    }
                }
            }
        });

        return $created;
    }
}
