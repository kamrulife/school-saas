<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Employee;
use App\Models\InventoryFund;
use App\Models\Payroll;
use App\Models\Transaction;
use App\Services\BarcodeSvg;
use App\Services\QrSvg;
use App\Support\Bn;
use App\Support\WebUploads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PayrollController extends Controller
{
    public function index(Request $request): Response
    {
        $month = $this->month($request);

        return Inertia::render('Admin/Payroll/Index', [
            'month' => $month,
            'rows' => $this->rows($month),
            'funds' => $this->funds(),
            'totals' => $this->totals($month),
        ]);
    }

    public function sheet(Request $request): Response
    {
        $month = $this->month($request);
        $date = Bn::date($month.'-01');

        return Inertia::render('Admin/Payroll/Sheet', [
            'month' => $month,
            'month_label' => $date ? Bn::month($date).' '.Bn::digits($date->year) : $month,
            'rows' => $this->rows($month),
            'totals' => $this->totals($month),
        ]);
    }

    public function slips(Request $request, QrSvg $qr, BarcodeSvg $barcode): Response
    {
        $month = $this->month($request);
        $date = Bn::date($month.'-01');
        $rows = $this->rows($month);
        $employeeId = $request->integer('employee');

        if ($employeeId) {
            $rows = array_values(array_filter(
                $rows,
                fn (array $row) => (int) $row['employee_id'] === $employeeId,
            ));
        }

        $rows = array_map(function (array $row) use ($qr, $barcode, $month) {
            $code = 'EMP'.str_pad((string) $row['employee_id'], 4, '0', STR_PAD_LEFT);
            $row['staff_id'] = $code;
            $row['barcode'] = $barcode->render($code.str_replace('-', '', $month), 1, 26);
            $row['qr'] = $qr->render(implode("\n", array_filter([
                $code,
                (string) $row['employee'],
                $month,
                'Net '.$row['net'],
                (string) $row['status'],
            ])), 120);

            return $row;
        }, $rows);

        return Inertia::render('Admin/Payroll/Slips', [
            'month' => $month,
            'month_label' => $date ? Bn::month($date).' '.Bn::digits($date->year) : $month,
            'rows' => $rows,
        ]);
    }

    public function generate(Request $request): RedirectResponse
    {
        $data = $request->validate(['month' => ['required', 'date_format:Y-m']]);
        $created = 0;
        $updated = 0;
        $missing = 0;

        foreach (Employee::where('status', 'active')->orderBy('name')->get() as $employee) {
            $basic = round((float) $employee->basic_salary, 2);
            if ($basic <= 0) {
                $missing++;
            }

            $row = Payroll::firstOrCreate(
                ['employee_id' => $employee->id, 'month' => $data['month']],
                [
                    'basic' => $basic,
                    'allowances' => 0,
                    'deductions' => 0,
                    'net' => $basic,
                    'status' => 'pending',
                ],
            );

            if ($row->wasRecentlyCreated) {
                $created++;

                continue;
            }

            $blankPaid = $row->status === 'paid'
                && $row->inventory_fund_id === null
                && round((float) $row->net, 2) === 0.0
                && $basic > 0;

            if ($row->status === 'paid' && ! $blankPaid) {
                continue;
            }

            $net = max(0, round($basic + (float) $row->allowances - (float) $row->deductions, 2));
            $same = round((float) $row->basic, 2) === $basic && round((float) $row->net, 2) === $net;
            if ($same && ! $blankPaid) {
                continue;
            }

            $row->update([
                'basic' => $basic,
                'net' => $net,
                'status' => 'pending',
                'paid_on' => $blankPaid ? null : $row->paid_on,
                'inventory_fund_id' => $blankPaid ? null : $row->inventory_fund_id,
            ]);
            $updated++;
        }

        Activity::record($request->user()->id, 'payroll.generated', "Generated payroll for {$data['month']}");

        return back()->with('success', $this->generateMessage($created, $updated, $missing));
    }

    public function update(Request $request, Payroll $payroll): RedirectResponse
    {
        if ($payroll->status === 'paid') {
            return back()->with('error', 'A paid salary cannot be changed.');
        }

        $data = $request->validate([
            'basic' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'allowances' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'deductions' => ['required', 'numeric', 'min:0', 'max:99999999'],
        ]);

        $payroll->update([
            'basic' => $data['basic'],
            'allowances' => $data['allowances'],
            'deductions' => $data['deductions'],
            'net' => max(0, round((float) $data['basic'] + (float) $data['allowances'] - (float) $data['deductions'], 2)),
        ]);

        $payroll->employee?->update(['basic_salary' => $data['basic']]);

        return back()->with('success', 'Salary updated.');
    }

    public function pay(Request $request, Payroll $payroll): RedirectResponse
    {
        $data = $request->validate([
            'inventory_fund_id' => ['required', 'exists:inventory_funds,id'],
        ]);

        try {
            $this->payRow($payroll, (int) $data['inventory_fund_id'], $request->user()->id);
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first() ?: 'Could not pay this salary.');
        }

        return back()->with('success', 'Salary paid from the fund.');
    }

    public function payAll(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'month' => ['required', 'date_format:Y-m'],
            'inventory_fund_id' => ['required', 'exists:inventory_funds,id'],
        ]);

        $paid = 0;
        $left = 0;

        $rows = Payroll::with('employee:id,name')
            ->where('month', $data['month'])
            ->where('status', '!=', 'paid')
            ->orderBy('id')
            ->get();

        foreach ($rows as $payroll) {
            try {
                $this->payRow($payroll, (int) $data['inventory_fund_id'], $request->user()->id);
                $paid++;
            } catch (ValidationException) {
                $left++;
            }
        }

        if ($paid === 0) {
            return back()->with('error', $left ? 'Fund balance is not enough. Salaries stay due.' : 'Nothing is due for this month.');
        }

        $message = "Paid {$paid} salary row(s) from the fund.";
        if ($left) {
            $message .= " {$left} stayed due because the fund ran out.";
        }

        return back()->with('success', $message);
    }

    /** @return list<array<string, mixed>> */
    private function rows(string $month): array
    {
        $dues = Payroll::query()
            ->where('status', '!=', 'paid')
            ->where('month', '<', $month)
            ->get(['employee_id', 'net'])
            ->groupBy('employee_id')
            ->map(fn ($group) => round((float) $group->sum('net'), 2));

        return Payroll::with('employee:id,name,designation,department,phone,photo')
            ->where('month', $month)
            ->orderBy('id')
            ->get()
            ->map(function (Payroll $p) use ($dues) {
                $previous = (float) ($dues[$p->employee_id] ?? 0);

                return [
                    'id' => $p->id,
                    'employee_id' => $p->employee_id,
                    'employee' => $p->employee?->name,
                    'designation' => $p->employee?->designation,
                    'department' => $p->employee?->department,
                    'phone' => $p->employee?->phone,
                    'photo_url' => WebUploads::url($p->employee?->photo),
                    'basic' => $p->basic,
                    'allowances' => $p->allowances,
                    'deductions' => $p->deductions,
                    'net' => $p->net,
                    'previous_due' => $previous,
                    'payable' => round((float) $p->net + $previous, 2),
                    'status' => $p->status,
                    'paid_on' => $p->paid_on?->toDateString(),
                ];
            })
            ->all();
    }

    /** @return array{net: float, previous_due: float, payable: float, pending: int} */
    private function totals(string $month): array
    {
        $rows = collect($this->rows($month));

        return [
            'net' => round((float) $rows->sum('net'), 2),
            'previous_due' => round((float) $rows->sum('previous_due'), 2),
            'payable' => round((float) $rows->where('status', '!=', 'paid')->sum('net') + (float) $rows->sum('previous_due'), 2),
            'pending' => $rows->where('status', '!=', 'paid')->count(),
        ];
    }

    /** @return list<array{id: int, name: string, balance: float}> */
    private function funds(): array
    {
        return InventoryFund::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'balance'])
            ->map(fn (InventoryFund $fund) => [
                'id' => $fund->id,
                'name' => $fund->name,
                'balance' => (float) $fund->balance,
            ])
            ->all();
    }

    private function generateMessage(int $created, int $updated, int $missing): string
    {
        $parts = [];
        if ($created > 0) {
            $parts[] = "{$created} জনের বেতন তৈরি হয়েছে।";
        }
        if ($updated > 0) {
            $parts[] = "{$updated} জনের বেতন নতুন মূল বেতন দিয়ে আপডেট হয়েছে।";
        }
        if ($parts === []) {
            $parts[] = 'এই মাসের বেতন আগেই তৈরি আছে।';
        }
        if ($missing > 0) {
            $parts[] = "{$missing} জনের মূল বেতন ০। কর্মচারী তালিকায় বেতন বসান, তারপর আবার মাস জেনারেট করুন।";
        }

        return implode(' ', $parts);
    }

    private function month(Request $request): string
    {
        $month = (string) $request->query('month', date('Y-m'));

        return preg_match('/^\d{4}-\d{2}$/', $month) ? $month : date('Y-m');
    }

    private function payRow(Payroll $payroll, int $fundId, int $userId): void
    {
        if ($payroll->status === 'paid') {
            throw ValidationException::withMessages(['payroll' => 'This salary is already paid.']);
        }

        DB::transaction(function () use ($payroll, $fundId, $userId) {
            $payroll->refresh();
            $amount = round((float) $payroll->net, 2);

            if ($amount > 0) {
                $fund = InventoryFund::query()->lockForUpdate()->findOrFail($fundId);
                if (! $fund->is_active) {
                    throw ValidationException::withMessages(['inventory_fund_id' => 'This fund is inactive.']);
                }
                if ((float) $fund->balance + 0.0001 < $amount) {
                    throw ValidationException::withMessages([
                        'inventory_fund_id' => 'Fund balance is not enough. Available: '.$fund->balance.'. This salary stays due.',
                    ]);
                }

                $fund->update(['balance' => round((float) $fund->balance - $amount, 2)]);

                Transaction::create([
                    'type' => 'expense',
                    'category' => 'Salary',
                    'amount' => $amount,
                    'date' => date('Y-m-d'),
                    'note' => trim(($payroll->employee?->name ?: 'Staff').' · '.$payroll->month),
                    'created_by' => $userId,
                ]);

                $payroll->inventory_fund_id = $fund->id;
            }

            $payroll->status = 'paid';
            $payroll->paid_on = date('Y-m-d');
            $payroll->save();

            Activity::record($userId, 'payroll.paid', "Paid salary for {$payroll->employee?->name}", 'success', $amount);
        });
    }
}
