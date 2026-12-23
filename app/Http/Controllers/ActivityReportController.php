<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\InventoryDistribution;
use App\Models\InventoryExpense;
use App\Models\InventoryFund;
use App\Models\InventoryPurchase;
use App\Models\InventoryStock;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\Transaction;
use App\Services\WebsiteSettings;
use App\Support\Bn;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class ActivityReportController extends Controller
{
    public function index(Request $request): Response
    {
        $report = $this->report($request);

        return Inertia::render(
            $request->boolean('print') ? 'Print/ActivityReport' : 'Admin/Reports/Activity',
            ['report' => $report],
        );
    }

    public function pdf(Request $request): HttpResponse
    {
        $lang = $request->query('lang') === 'en' ? 'en' : 'bn';
        $report = $this->report($request);
        if ($lang === 'en') {
            $from = Carbon::parse($report['from']);
            $to = Carbon::parse($report['to']);
            $report['title'] = $report['title_key'];
            $report['range_label'] = $from->format('d M Y').($report['from'] === $report['to'] ? '' : ' – '.$to->format('d M Y'));
        }
        $font = null;
        foreach (['C:/Windows/Fonts/Nirmala.ttf', 'C:/Windows/Fonts/nirmala.ttf'] as $path) {
            if (is_file($path)) {
                $font = str_replace('\\', '/', $path);
                break;
            }
        }

        $phrases = $lang === 'en' ? [] : $this->banglaPhrases();

        return Pdf::loadView('reports.activity', [
            'report' => $report,
            'fontFile' => $font,
            'lang' => $lang,
            'say' => fn (string $key) => $phrases[$key] ?? $key,
        ])
            ->setPaper('a4', 'portrait')
            ->download('activity-'.$report['period'].'-'.$report['from'].'.pdf');
    }

    private function report(Request $request): array
    {
        $period = (string) $request->query('period', 'monthly');
        if (! in_array($period, ['daily', 'weekly', 'monthly', 'yearly'], true)) {
            $period = 'monthly';
        }

        try {
            $anchor = Carbon::parse((string) $request->query('date', now()->toDateString()))->startOfDay();
        } catch (\Throwable) {
            $anchor = now()->startOfDay();
        }

        [$from, $to, $prev, $next] = match ($period) {
            'daily' => [
                $anchor->copy(),
                $anchor->copy(),
                $anchor->copy()->subDay(),
                $anchor->copy()->addDay(),
            ],
            'weekly' => [
                $anchor->copy()->startOfWeek(Carbon::SATURDAY),
                $anchor->copy()->endOfWeek(Carbon::FRIDAY),
                $anchor->copy()->subWeek(),
                $anchor->copy()->addWeek(),
            ],
            'yearly' => [
                $anchor->copy()->startOfYear(),
                $anchor->copy()->endOfYear(),
                $anchor->copy()->subYear(),
                $anchor->copy()->addYear(),
            ],
            default => [
                $anchor->copy()->startOfMonth(),
                $anchor->copy()->endOfMonth(),
                $anchor->copy()->subMonth(),
                $anchor->copy()->addMonth(),
            ],
        };

        $fromDate = $from->toDateString();
        $toDate = $to->toDateString();

        $feeIncome = round((float) Payment::query()->whereBetween('paid_on', [$fromDate, $toDate])->sum('amount'), 2);
        $incomeGroups = Transaction::query()
            ->where('type', 'income')
            ->where('category', '!=', 'Fees')
            ->whereBetween('date', [$fromDate, $toDate])
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->orderByDesc('total')
            ->get();
        $otherIncome = round((float) $incomeGroups->sum('total'), 2);

        $expenseGroups = Transaction::query()
            ->where('type', 'expense')
            ->whereBetween('date', [$fromDate, $toDate])
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->orderByDesc('total')
            ->get();
        $expense = round((float) $expenseGroups->sum('total'), 2);
        $income = round($feeIncome + $otherIncome, 2);
        $profit = round($income - $expense, 2);

        $transactions = Transaction::query()
            ->whereBetween('date', [$fromDate, $toDate])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(80)
            ->get()
            ->map(fn (Transaction $row) => [
                'date' => $row->date?->toDateString(),
                'type' => $row->type,
                'category' => $row->category ?: '—',
                'amount' => (float) $row->amount,
                'note' => (string) ($row->note ?? ''),
            ])
            ->all();

        $purchaseQuery = InventoryPurchase::query()->whereBetween('purchased_on', [$fromDate, $toDate]);
        $purchaseTotals = [
            'count' => (int) (clone $purchaseQuery)->count(),
            'total' => round((float) (clone $purchaseQuery)->sum('total'), 2),
            'paid' => round((float) (clone $purchaseQuery)->sum('paid'), 2),
            'due' => round((float) (clone $purchaseQuery)->sum('due'), 2),
        ];
        $purchases = (clone $purchaseQuery)
            ->with('supplier:id,name')
            ->orderBy('purchased_on')
            ->orderBy('id')
            ->limit(80)
            ->get();

        $expenseQuery = InventoryExpense::query()->whereBetween('spent_on', [$fromDate, $toDate]);
        $inventoryExpenseTotal = round((float) (clone $expenseQuery)->sum('amount'), 2);
        $expenses = (clone $expenseQuery)
            ->orderBy('spent_on')
            ->orderBy('id')
            ->limit(80)
            ->get()
            ->map(fn (InventoryExpense $row) => [
                'date' => $row->spent_on?->toDateString(),
                'no' => $row->expense_no,
                'title' => $row->title,
                'category' => $row->category ?: '—',
                'amount' => (float) $row->amount,
                'method' => $row->method,
            ])
            ->all();

        $distributions = InventoryDistribution::query()
            ->with(['warehouse:id,name', 'items.item:id,name,unit'])
            ->whereBetween('issued_on', [$fromDate, $toDate])
            ->orderBy('issued_on')
            ->orderBy('id')
            ->limit(80)
            ->get()
            ->map(function (InventoryDistribution $row) {
                $items = $row->items->map(fn ($line) => trim(($line->item?->name ?: 'Item').' × '.rtrim(rtrim(number_format((float) $line->quantity, 2, '.', ''), '0'), '.')))->implode(', ');

                return [
                    'date' => $row->issued_on?->toDateString(),
                    'issue_no' => $row->issue_no,
                    'warehouse' => (string) ($row->warehouse?->name ?? ''),
                    'recipient' => $row->recipient_name,
                    'items' => $items,
                    'qty' => round((float) $row->items->sum('quantity'), 2),
                ];
            })
            ->all();

        $stocks = InventoryStock::query()
            ->with(['item:id,name,unit,last_cost', 'warehouse:id,name'])
            ->where('quantity', '>', 0)
            ->orderBy('inventory_item_id')
            ->limit(200)
            ->get()
            ->map(function (InventoryStock $row) {
                $qty = (float) $row->quantity;
                $cost = (float) ($row->item?->last_cost ?? 0);

                return [
                    'item' => (string) ($row->item?->name ?? ''),
                    'warehouse' => (string) ($row->warehouse?->name ?? ''),
                    'qty' => $qty,
                    'unit' => (string) ($row->item?->unit ?? ''),
                    'cost' => $cost,
                    'value' => round($qty * $cost, 2),
                ];
            })
            ->all();

        $funds = InventoryFund::query()
            ->orderBy('name')
            ->get()
            ->map(fn (InventoryFund $fund) => [
                'name' => $fund->name,
                'balance' => (float) $fund->balance,
                'active' => (bool) $fund->is_active,
            ])
            ->all();

        $activities = Activity::query()
            ->with('user:id,name')
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->orderByDesc('id')
            ->limit(60)
            ->get()
            ->map(fn (Activity $row) => [
                'at' => $row->created_at?->format('Y-m-d H:i'),
                'user' => (string) ($row->user?->name ?? ''),
                'type' => $row->type,
                'description' => $row->description,
                'status' => $row->status,
                'amount' => $row->amount === null ? null : (float) $row->amount,
            ])
            ->all();

        $web = app(WebsiteSettings::class);
        $titles = [
            'daily' => ['Daily report', 'দৈনিক রিপোর্ট'],
            'weekly' => ['Weekly report', 'সাপ্তাহিক রিপোর্ট'],
            'monthly' => ['Monthly report', 'মাসিক রিপোর্ট'],
            'yearly' => ['Yearly report', 'বাৎসরিক রিপোর্ট'],
        ];

        $incomeLines = array_values(array_filter([
            ['label' => 'Fee collection', 'amount' => $feeIncome],
            ...$incomeGroups->map(fn ($row) => [
                'label' => (string) ($row->category ?: 'Other income'),
                'amount' => round((float) $row->total, 2),
            ])->all(),
        ], fn ($line) => $line['amount'] > 0));

        return [
            'period' => $period,
            'title_key' => $titles[$period][0],
            'title' => $titles[$period][1],
            'anchor' => $anchor->toDateString(),
            'from' => $fromDate,
            'to' => $toDate,
            'prev' => $prev->toDateString(),
            'next' => $next->toDateString(),
            'range_label' => Bn::longDate($from).($fromDate === $toDate ? '' : ' – '.Bn::longDate($to)),
            'school' => [
                'name' => $web->schoolName(),
                'address' => trim(preg_replace('/\s+/u', ' ', str_replace(["\r\n", "\n", "\r"], ', ', (string) $web->get('web_address')))),
                'phone' => (string) $web->get('web_phone'),
            ],
            'summary' => [
                'fee_income' => $feeIncome,
                'other_income' => $otherIncome,
                'income' => $income,
                'expense' => $expense,
                'profit' => $profit,
                'outstanding_fees' => round((float) Invoice::query()->whereIn('status', ['unpaid', 'partial'])->get()->sum(fn (Invoice $invoice) => $invoice->due()), 2),
                'purchase_due' => round((float) InventoryPurchase::query()->where('due', '>', 0)->sum('due'), 2),
                'stock_value' => round(array_sum(array_column($stocks, 'value')), 2),
                'fund_balance' => round(array_sum(array_column($funds, 'balance')), 2),
            ],
            'income_lines' => $incomeLines,
            'expense_lines' => $expenseGroups->map(fn ($row) => [
                'label' => (string) ($row->category ?: 'Other expense'),
                'amount' => round((float) $row->total, 2),
            ])->values()->all(),
            'transactions' => $transactions,
            'purchases' => $purchases->map(fn (InventoryPurchase $row) => [
                'date' => $row->purchased_on?->toDateString(),
                'bill_no' => $row->bill_no,
                'supplier' => (string) ($row->supplier?->name ?? ''),
                'total' => (float) $row->total,
                'paid' => (float) $row->paid,
                'due' => (float) $row->due,
                'status' => $row->status,
            ])->all(),
            'purchase_totals' => $purchaseTotals,
            'inventory_expenses' => $expenses,
            'inventory_expense_total' => $inventoryExpenseTotal,
            'distributions' => $distributions,
            'attendance' => $this->attendance($fromDate, $toDate, $period),
            'stocks' => $stocks,
            'funds' => $funds,
            'activities' => $activities,
        ];
    }

    private function attendance(string $from, string $to, string $period): array
    {
        $students = $this->statusCounts(Attendance::class, $from, $to);
        $staff = $this->statusCounts(StaffAttendance::class, $from, $to);

        return [
            'mode' => $period === 'daily' ? 'day' : 'span',
            'students' => $students,
            'staff' => $staff,
            'student_rows' => $period === 'daily'
                ? $this->dailyStudents($from)
                : $this->spanStudents($from, $to),
            'staff_rows' => $period === 'daily'
                ? $this->dailyStaff($from)
                : $this->spanStaff($from, $to),
            'days' => in_array($period, ['weekly', 'monthly'], true) ? $this->attendanceDays($from, $to) : [],
        ];
    }

    private function statusCounts(string $model, string $from, string $to): array
    {
        $counts = $model::query()
            ->whereBetween('date', [$from, $to])
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $present = (int) ($counts['present'] ?? 0);
        $absent = (int) ($counts['absent'] ?? 0);
        $late = (int) ($counts['late'] ?? 0);
        $leave = (int) ($counts['leave'] ?? 0);
        $marked = $present + $absent + $late + $leave;

        return [
            'present' => $present,
            'absent' => $absent,
            'late' => $late,
            'leave' => $leave,
            'marked' => $marked,
            'rate' => $marked > 0 ? round((($present + $late) / $marked) * 100, 1) : 0,
        ];
    }

    private function dailyStudents(string $date): array
    {
        return Attendance::query()
            ->with(['student:id,name,name_bn,roll_no,school_class_id', 'student.schoolClass:id,name'])
            ->whereDate('date', $date)
            ->whereIn('status', ['absent', 'late', 'leave'])
            ->orderBy('status')
            ->limit(200)
            ->get()
            ->map(function (Attendance $row) {
                $student = $row->student;

                return [
                    'name' => (string) ($student?->name ?? ''),
                    'name_bn' => (string) ($student?->name_bn ?? ''),
                    'roll' => $student?->roll_no === null ? '' : (string) $student->roll_no,
                    'class_name' => (string) ($student?->schoolClass?->name ?? ''),
                    'status' => $row->status,
                ];
            })
            ->all();
    }

    private function dailyStaff(string $date): array
    {
        return StaffAttendance::query()
            ->with('employee:id,name,designation')
            ->whereDate('date', $date)
            ->whereIn('status', ['absent', 'late', 'leave'])
            ->orderBy('status')
            ->limit(200)
            ->get()
            ->map(fn (StaffAttendance $row) => [
                'name' => (string) ($row->employee?->name ?? ''),
                'extra' => (string) ($row->employee?->designation ?? ''),
                'status' => $row->status,
            ])
            ->all();
    }

    private function spanStudents(string $from, string $to): array
    {
        $rows = Attendance::query()
            ->whereBetween('date', [$from, $to])
            ->selectRaw("student_id, SUM(status = 'present') as present_days, SUM(status = 'absent') as absent_days, SUM(status = 'late') as late_days, SUM(status = 'leave') as leave_days")
            ->groupBy('student_id')
            ->havingRaw("SUM(status = 'absent') > 0 OR SUM(status = 'late') > 0")
            ->orderByDesc('absent_days')
            ->limit(40)
            ->get();

        $students = Student::query()
            ->with('schoolClass:id,name')
            ->whereIn('id', $rows->pluck('student_id'))
            ->get()
            ->keyBy('id');

        return $rows->map(function ($row) use ($students) {
            $student = $students->get($row->student_id);

            return [
                'name' => (string) ($student?->name ?? ''),
                'name_bn' => (string) ($student?->name_bn ?? ''),
                'roll' => $student?->roll_no === null ? '' : (string) $student->roll_no,
                'class_name' => (string) ($student?->schoolClass?->name ?? ''),
                'present' => (int) $row->present_days,
                'absent' => (int) $row->absent_days,
                'late' => (int) $row->late_days,
                'leave' => (int) $row->leave_days,
            ];
        })->all();
    }

    private function spanStaff(string $from, string $to): array
    {
        $rows = StaffAttendance::query()
            ->whereBetween('date', [$from, $to])
            ->selectRaw("employee_id, SUM(status = 'present') as present_days, SUM(status = 'absent') as absent_days, SUM(status = 'late') as late_days, SUM(status = 'leave') as leave_days")
            ->groupBy('employee_id')
            ->havingRaw("SUM(status = 'absent') > 0 OR SUM(status = 'late') > 0")
            ->orderByDesc('absent_days')
            ->limit(40)
            ->get();

        $employees = Employee::query()
            ->whereIn('id', $rows->pluck('employee_id'))
            ->get(['id', 'name', 'designation'])
            ->keyBy('id');

        return $rows->map(function ($row) use ($employees) {
            $employee = $employees->get($row->employee_id);

            return [
                'name' => (string) ($employee?->name ?? ''),
                'extra' => (string) ($employee?->designation ?? ''),
                'present' => (int) $row->present_days,
                'absent' => (int) $row->absent_days,
                'late' => (int) $row->late_days,
                'leave' => (int) $row->leave_days,
            ];
        })->all();
    }

    private function attendanceDays(string $from, string $to): array
    {
        $days = [];
        $add = function ($rows, string $prefix) use (&$days) {
            foreach ($rows as $row) {
                $date = $row->date instanceof \DateTimeInterface ? $row->date->format('Y-m-d') : (string) $row->date;
                $days[$date]['date'] = $date;
                $days[$date][$prefix.'_'.$row->status] = (int) $row->total;
            }
        };

        $add(
            Attendance::query()->whereBetween('date', [$from, $to])->selectRaw('date, status, COUNT(*) as total')->groupBy('date', 'status')->get(),
            'student',
        );
        $add(
            StaffAttendance::query()->whereBetween('date', [$from, $to])->selectRaw('date, status, COUNT(*) as total')->groupBy('date', 'status')->get(),
            'staff',
        );

        ksort($days);

        return array_values($days);
    }

    private function banglaPhrases(): array
    {
        return [
            'Total income' => 'মোট আয়',
            'Total expense' => 'মোট ব্যয়',
            'Fee' => 'ফি',
            'Other income' => 'অন্যান্য',
            'Profit' => 'লাভ',
            'Loss' => 'ক্ষতি',
            'Outstanding fees' => 'বকেয়া ফি',
            'Purchase due' => 'ক্রয় বকেয়া',
            'Stock value' => 'স্টক',
            'Fund balance' => 'ফান্ড',
            'Student attendance' => 'শিক্ষার্থী হাজিরা',
            'Attendance rate' => 'উপস্থিতির হার',
            'Present' => 'উপস্থিত',
            'Absent' => 'অনুপস্থিত',
            'Late' => 'দেরি',
            'Leave' => 'ছুটি',
            'Name' => 'নাম',
            'Roll / class' => 'রোল / শ্রেণি',
            'Status' => 'অবস্থা',
            'Designation' => 'পদবি',
            'Staff attendance' => 'স্টাফ হাজিরা',
            'Student exceptions' => 'শিক্ষার্থী — অনুপস্থিত, দেরি ও ছুটি',
            'Student absences' => 'শিক্ষার্থী — অনুপস্থিতি',
            'Staff exceptions' => 'স্টাফ — অনুপস্থিত, দেরি ও ছুটি',
            'Staff absences' => 'স্টাফ — অনুপস্থিতি',
            'Everyone is present, or attendance was not taken.' => 'সবাই উপস্থিত, অথবা এই দিনে হাজিরা নেই।',
            'No absence or late.' => 'অনুপস্থিত বা দেরি নেই।',
            'Daily attendance' => 'দিনভিত্তিক হাজিরা',
            'Date' => 'তারিখ',
            'Students present' => 'শিক্ষার্থী উপস্থিত',
            'Students absent' => 'শিক্ষার্থী অনুপস্থিত',
            'Staff present' => 'স্টাফ উপস্থিত',
            'Staff absent' => 'স্টাফ অনুপস্থিত',
            'Income' => 'আয়',
            'Expense' => 'ব্যয়',
            'No income in this period.' => 'এই সময়ে কোনো আয় নেই।',
            'No expense in this period.' => 'এই সময়ে কোনো ব্যয় নেই।',
            'Ledger' => 'আয়-ব্যয়ের হিসাব',
            'Type' => 'ধরন',
            'Head' => 'খাত',
            'Details' => 'বিবরণ',
            'Amount' => 'টাকা',
            'No transaction in this period.' => 'এই সময়ে কোনো লেনদেন নেই।',
            'Inventory purchases' => 'ইনভেন্টরি ক্রয়',
            'Total' => 'মোট',
            'Bill' => 'বিল',
            'Supplier' => 'সরবরাহকারী',
            'Paid' => 'পরিশোধ',
            'Due' => 'বকেয়া',
            'No purchase in this period.' => 'এই সময়ে কোনো ক্রয় নেই।',
            'Inventory expenses' => 'ইনভেন্টরি খরচ',
            'Number' => 'নম্বর',
            'No inventory expense in this period.' => 'এই সময়ে কোনো ইনভেন্টরি খরচ নেই।',
            'Distribution' => 'বিতরণ',
            'Issue' => 'ইস্যু',
            'Warehouse' => 'গুদাম',
            'Recipient' => 'গ্রহীতা',
            'Item' => 'পণ্য',
            'No distribution in this period.' => 'এই সময়ে কোনো বিতরণ নেই।',
            'Current stock' => 'বর্তমান স্টক',
            'Quantity' => 'পরিমাণ',
            'Value' => 'মূল্য',
            'No stock.' => 'স্টক নেই।',
            'Funds' => 'ফান্ড',
            'Closed' => 'বন্ধ',
            'No fund.' => 'কোনো ফান্ড নেই।',
            'Activity log' => 'কার্যক্রম',
            'Time' => 'সময়',
            'By' => 'কে',
            'No activity in this period.' => 'এই সময়ে কোনো কার্যক্রম নেই।',
            'Fee collection' => 'ফি আদায়',
            'Other expense' => 'অন্যান্য ব্যয়',
            'Salary' => 'বেতন',
            'Inventory purchase' => 'ইনভেন্টরি ক্রয়',
            'Inventory expense' => 'ইনভেন্টরি খরচ',
            'Admission Fee' => 'ভর্তি ফি',
            'Roll' => 'রোল',
            'records' => 'টি',
            'Daily report' => 'দৈনিক রিপোর্ট',
            'Weekly report' => 'সাপ্তাহিক রিপোর্ট',
            'Monthly report' => 'মাসিক রিপোর্ট',
            'Yearly report' => 'বাৎসরিক রিপোর্ট',
        ];
    }
}
