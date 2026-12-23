<?php

namespace Database\Seeders;

use App\Models\FeeHead;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use App\Support\Serial;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class FeeInvoiceSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = User::query()->where('role', User::ROLE_ADMIN)->value('id');

        $heads = [
            ['name' => 'মাসিক বেতন', 'amount' => 1500, 'frequency' => 'monthly'],
            ['name' => 'ভর্তি ফি', 'amount' => 5000, 'frequency' => 'once'],
            ['name' => 'পরীক্ষা ফি', 'amount' => 800, 'frequency' => 'term'],
            ['name' => 'লাইব্রেরি ফি', 'amount' => 300, 'frequency' => 'yearly'],
        ];

        $feeHeads = collect($heads)->map(function (array $row) {
            return FeeHead::query()->updateOrCreate(
                ['name' => $row['name']],
                ['amount' => $row['amount'], 'frequency' => $row['frequency']],
            );
        });

        $tuition = $feeHeads->firstWhere('name', 'মাসিক বেতন');
        $admission = $feeHeads->firstWhere('name', 'ভর্তি ফি');
        $exam = $feeHeads->firstWhere('name', 'পরীক্ষা ফি');
        $library = $feeHeads->firstWhere('name', 'লাইব্রেরি ফি');

        $students = Student::query()
            ->where('status', 'active')
            ->orderBy('id')
            ->get(['id', 'name']);

        if ($students->isEmpty()) {
            return;
        }

        $year = date('Y');
        $period = now()->format('M Y');

        foreach ($students as $index => $student) {
            $this->ensureInvoice($student->id, $tuition, "মাসিক বেতন · {$period}", $period, $tuition->amount, 0, now()->addDays(10)->toDateString(), 'unpaid', $adminId, $year);

            // Every 3rd student has a partially paid exam fee.
            if ($index % 3 === 0) {
                $inv = $this->ensureInvoice($student->id, $exam, 'মধ্যবর্তী পরীক্ষা ফি', 'Term 1', $exam->amount, 0, now()->subDays(3)->toDateString(), 'unpaid', $adminId, $year);
                if ($inv && (float) $inv->paid <= 0) {
                    Payment::query()->create([
                        'receipt_no' => Serial::next('payments', 'receipt_no', 'RCP-'.$year.'-'),
                        'invoice_id' => $inv->id,
                        'amount' => 300,
                        'method' => 'cash',
                        'paid_on' => Carbon::now()->subDays(2)->toDateString(),
                        'received_by' => $adminId,
                        'note' => 'আংশিক পরিশোধ',
                    ]);
                    $inv->refreshTotals();
                }
            }

            // Every 2nd student has a paid library fee.
            if ($index % 2 === 0) {
                $inv = $this->ensureInvoice($student->id, $library, 'লাইব্রেরি ফি '.$year, (string) $year, $library->amount, 0, now()->subDays(20)->toDateString(), 'unpaid', $adminId, $year);
                if ($inv && (float) $inv->paid <= 0) {
                    Payment::query()->create([
                        'receipt_no' => Serial::next('payments', 'receipt_no', 'RCP-'.$year.'-'),
                        'invoice_id' => $inv->id,
                        'amount' => $library->amount,
                        'method' => 'bkash',
                        'paid_on' => Carbon::now()->subDays(15)->toDateString(),
                        'received_by' => $adminId,
                        'note' => 'সম্পূর্ণ পরিশোধ',
                    ]);
                    $inv->refreshTotals();
                }
            }

            // First few students also get admission due.
            if ($index < 5) {
                $this->ensureInvoice($student->id, $admission, 'ভর্তি ফি', (string) $year, $admission->amount, 500, now()->addDays(20)->toDateString(), 'unpaid', $adminId, $year);
            }
        }
    }

    private function ensureInvoice(
        int $studentId,
        ?FeeHead $head,
        string $title,
        ?string $period,
        float $amount,
        float $discount,
        ?string $dueOn,
        string $status,
        ?int $adminId,
        string $year,
    ): ?Invoice {
        if (! $head) {
            return null;
        }

        $existing = Invoice::query()
            ->where('student_id', $studentId)
            ->where('fee_head_id', $head->id)
            ->where('title', $title)
            ->first();

        if ($existing) {
            return $existing;
        }

        return Invoice::query()->create([
            'invoice_no' => Serial::next('invoices', 'invoice_no', "INV-{$year}-"),
            'student_id' => $studentId,
            'fee_head_id' => $head->id,
            'title' => $title,
            'period' => $period,
            'amount' => $amount,
            'discount' => $discount,
            'paid' => 0,
            'due_on' => $dueOn,
            'status' => $status,
            'created_by' => $adminId,
        ]);
    }
}
