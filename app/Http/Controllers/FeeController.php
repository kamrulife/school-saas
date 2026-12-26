<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\ClassFee;
use App\Models\FeeHead;
use App\Models\InventoryFund;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Transaction;
use App\Services\InventoryService;
use App\Support\FeeFunds;
use App\Support\Lookups;
use App\Support\Serial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FeeController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => (string) $request->query('status', ''),
            'class_id' => (string) $request->query('class_id', ''),
            'fee_item' => trim((string) $request->query('fee_item', '')),
            'from_date' => (string) $request->query('from_date', ''),
            'to_date' => (string) $request->query('to_date', ''),
        ];

        $baseQuery = Invoice::query()
            ->when($filters['status'] !== '', fn ($q) => $q->where('status', $filters['status']))
            ->when($filters['class_id'] !== '', fn ($q) => $q->whereHas('student', fn ($s) => $s->where('school_class_id', $filters['class_id'])))
            ->when($filters['fee_item'] !== '', function ($q) use ($filters) {
                $item = $filters['fee_item'];
                $q->where(fn ($w) => $w->where('title', $item)
                    ->orWhereHas('feeHead', fn ($fh) => $fh->where('name', $item)));
            })
            ->when($filters['from_date'] !== '', fn ($q) => $q->whereDate('created_at', '>=', $filters['from_date']))
            ->when($filters['to_date'] !== '', fn ($q) => $q->whereDate('created_at', '<=', $filters['to_date']))
            ->when($filters['q'] !== '', function ($q) use ($filters) {
                $like = '%'.addcslashes($filters['q'], '%_\\').'%';
                $q->where(fn ($w) => $w->where('invoice_no', 'like', $like)
                    ->orWhere('title', 'like', $like)
                    ->orWhereHas('student', fn ($s) => $s->where('name', 'like', $like)->orWhere('student_uid', 'like', $like)));
            });

        $page = (clone $baseQuery)
            ->with(['student:id,name,student_uid,school_class_id,roll_no', 'student.schoolClass:id,name', 'feeHead:id,name'])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        if ($filters['fee_item'] !== '' || $filters['from_date'] !== '' || $filters['to_date'] !== '') {
            $filteredInvoices = (clone $baseQuery)->get();
            $collected = (float) $filteredInvoices->sum(fn (Invoice $i) => (float) $i->paid);
            $due = (float) $filteredInvoices->whereIn('status', ['unpaid', 'partial'])->sum(fn (Invoice $i) => $i->due());
        } else {
            $collected = (float) Payment::sum('amount');
            $due = (float) Invoice::whereIn('status', ['unpaid', 'partial'])->get()->sum(fn (Invoice $i) => $i->due());
        }

        $feeItems = FeeHead::query()
            ->orderBy('name')
            ->pluck('name')
            ->merge(Invoice::query()->whereNotNull('title')->where('title', '!=', '')->distinct()->pluck('title'))
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        return Inertia::render('Admin/Fees/Index', [
            'invoices' => $page->getCollection()->map(fn (Invoice $i) => $this->row($i))->values(),
            'pagination' => [
                'current' => $page->currentPage(),
                'last' => $page->lastPage(),
                'total' => $page->total(),
                'prev' => $page->previousPageUrl(),
                'next' => $page->nextPageUrl(),
            ],
            'filters' => $filters,
            'lookups' => Lookups::many(['students', 'classes', 'fee_heads']),
            'funds' => InventoryFund::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'balance']),
            'default_fund_id' => FeeFunds::ensureDefault()->id,
            'monthly_heads' => FeeHead::where('frequency', 'monthly')->orderBy('name')->get(['id', 'name', 'amount'])
                ->map(fn (FeeHead $f) => ['id' => $f->id, 'label' => $f->name, 'amount' => (float) $f->amount])->values(),
            'exam_heads' => FeeHead::where('frequency', 'exam')->orderBy('name')->get(['id', 'name', 'amount'])
                ->map(fn (FeeHead $f) => ['id' => $f->id, 'label' => $f->name, 'amount' => (float) $f->amount])->values(),
            'class_fees' => ClassFee::get(['school_class_id', 'fee_head_id', 'amount', 'charge_day'])
                ->map(fn (ClassFee $f) => [
                    'class_id' => $f->school_class_id,
                    'fee_head_id' => $f->fee_head_id,
                    'amount' => (float) $f->amount,
                    'charge_day' => (int) $f->charge_day,
                ])->values(),
            'fee_items' => $feeItems,
            'trashed_invoices' => Invoice::onlyTrashed()
                ->with(['student:id,name,student_uid,school_class_id,roll_no', 'student.schoolClass:id,name', 'feeHead:id,name'])
                ->latest('deleted_at')
                ->limit(50)
                ->get()
                ->map(fn (Invoice $i) => $this->row($i))
                ->values(),
            'stats' => [
                ['label' => 'Collected', 'value' => $collected, 'type' => 'money'],
                ['label' => 'Due', 'value' => $due, 'type' => 'money'],
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_id' => ['nullable', 'exists:students,id'],
            'class_id' => ['nullable', 'exists:school_classes,id'],
            'fee_head_id' => ['nullable', 'exists:fee_heads,id'],
            'title' => ['nullable', 'string', 'max:120'],
            'period' => ['nullable', 'string', 'max:30'],
            'amount' => ['nullable', 'numeric', 'gt:0', 'max:99999999'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'due_on' => ['nullable', 'date'],
        ]);

        $head = ($data['fee_head_id'] ?? null) ? FeeHead::find($data['fee_head_id']) : null;
        $amount = (float) ($data['amount'] ?? $head?->amount ?? 0);
        $title = ($data['title'] ?? '') !== '' ? $data['title'] : ($head?->name ?? 'Fee');

        if ($amount <= 0) {
            return back()->withErrors(['amount' => 'Enter an amount, or pick a fee head with a default amount.']);
        }

        $students = collect();

        if (! empty($data['student_id'])) {
            $students = Student::whereKey($data['student_id'])->get();
        } elseif (! empty($data['class_id'])) {
            $students = Student::where('status', 'active')->where('school_class_id', $data['class_id'])->get();
        }

        if ($students->isEmpty()) {
            return back()->withErrors(['student_id' => 'Pick a student or a class.']);
        }

        $year = date('Y');
        $count = 0;

        foreach ($students as $student) {
            Invoice::create([
                'invoice_no' => Serial::next('invoices', 'invoice_no', "INV-{$year}-"),
                'student_id' => $student->id,
                'fee_head_id' => $head?->id,
                'title' => $title,
                'period' => $data['period'] ?? null,
                'amount' => $amount,
                'discount' => (float) ($data['discount'] ?? 0),
                'paid' => 0,
                'due_on' => $data['due_on'] ?? null,
                'status' => 'unpaid',
                'created_by' => $request->user()->id,
            ]);
            $count++;
        }

        Activity::record($request->user()->id, 'invoice.created', "Created {$count} invoice(s) for {$title}", 'success', $amount * $count);

        return back()->with('success', $count === 1 ? 'Invoice created.' : "{$count} invoices created.");
    }

    /** Bill active students in the chosen classes. Due date is the charge day of that month. */
    public function generateMonthly(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'month' => ['required', 'date_format:Y-m'],
            'fee_head_id' => ['required', 'exists:fee_heads,id'],
            'classes' => ['required', 'array', 'min:1'],
            'classes.*.id' => ['required', 'integer', 'exists:school_classes,id'],
            'classes.*.selected' => ['required', 'boolean'],
            'classes.*.amount' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'classes.*.charge_day' => ['nullable', 'integer', 'min:1', 'max:28'],
        ]);

        $head = FeeHead::where('frequency', 'monthly')->find($data['fee_head_id']);

        if (! $head) {
            return back()->withErrors(['fee_head_id' => 'Pick a monthly fee head.']);
        }

        $rows = collect($data['classes']);
        $selected = $rows->filter(fn ($row) => (bool) $row['selected'])->values();

        if ($selected->isEmpty()) {
            return back()->withErrors(['classes' => 'Select at least one class.']);
        }

        if ($selected->contains(fn ($row) => (float) ($row['amount'] ?? 0) <= 0)) {
            return back()->withErrors(['classes' => 'Enter an amount for every selected class.']);
        }

        $period = $data['month'];
        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($request, $head, $rows, $selected, $period, &$created, &$skipped) {
            foreach ($rows as $row) {
                $amount = round((float) ($row['amount'] ?? 0), 2);
                if ($amount <= 0) {
                    continue;
                }

                ClassFee::updateOrCreate(
                    ['school_class_id' => $row['id'], 'fee_head_id' => $head->id],
                    ['amount' => $amount, 'charge_day' => (int) ($row['charge_day'] ?? 10)],
                );
            }

            $classes = SchoolClass::whereIn('id', $selected->pluck('id'))->get()->keyBy('id');

            foreach ($selected as $row) {
                $class = $classes->get($row['id']);
                if (! $class) {
                    continue;
                }

                $amount = round((float) $row['amount'], 2);
                $day = (int) ($row['charge_day'] ?? 10);
                $dueOn = Carbon::createFromFormat('Y-m-d', $period.'-'.str_pad((string) $day, 2, '0', STR_PAD_LEFT))->toDateString();
                $students = Student::where('status', 'active')->where('school_class_id', $class->id)->get();

                foreach ($students as $student) {
                    $exists = Invoice::where('student_id', $student->id)
                        ->where('fee_head_id', $head->id)
                        ->where('period', $period)
                        ->exists();

                    if ($exists) {
                        $skipped++;
                        continue;
                    }

                    Invoice::create([
                        'invoice_no' => Serial::next('invoices', 'invoice_no', 'INV-'.substr($period, 0, 4).'-'),
                        'student_id' => $student->id,
                        'fee_head_id' => $head->id,
                        'title' => $head->name,
                        'period' => $period,
                        'amount' => $amount,
                        'discount' => 0,
                        'paid' => 0,
                        'due_on' => $dueOn,
                        'status' => 'unpaid',
                        'created_by' => $request->user()->id,
                    ]);
                    $created++;
                }
            }
        });

        Activity::record($request->user()->id, 'invoice.created', "Generated {$created} monthly invoice(s) for {$head->name} ({$period})", 'success');

        $message = $created === 1 ? '1 monthly invoice created.' : "{$created} monthly invoices created.";
        if ($skipped > 0) {
            $message .= " {$skipped} already billed for this month were skipped.";
        }

        return back()->with('success', $message);
    }

    /** Store a different exam fee for each class. Invoices are created later, when an exam is created. */
    public function saveExamFees(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'fee_head_id' => ['required', 'exists:fee_heads,id'],
            'classes' => ['required', 'array', 'min:1'],
            'classes.*.id' => ['required', 'integer', 'exists:school_classes,id'],
            'classes.*.amount' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ]);

        $head = FeeHead::where('frequency', 'exam')->find($data['fee_head_id']);

        if (! $head) {
            return back()->withErrors(['fee_head_id' => 'Pick a fee head whose frequency is Exam.']);
        }

        foreach ($data['classes'] as $row) {
            ClassFee::updateOrCreate(
                ['school_class_id' => $row['id'], 'fee_head_id' => $head->id],
                ['amount' => round((float) ($row['amount'] ?? 0), 2), 'charge_day' => 1],
            );
        }

        return back()->with('success', 'Exam fees saved. A school or board exam adds them. Class tests and online exams do not.');
    }

    public function pay(Request $request, Invoice $invoice, InventoryService $inventory): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'inventory_fund_id' => ['required', 'exists:inventory_funds,id'],
            'method' => ['required', Rule::in(['cash', 'bank', 'bkash', 'nagad', 'card', 'other'])],
            'reference' => ['nullable', 'string', 'max:80'],
            'paid_on' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $due = $invoice->due();

        if ($data['amount'] - $due > 0.009) {
            return back()->withErrors(['amount' => "Only {$due} is due on this invoice."]);
        }

        $fund = FeeFunds::resolve((int) $data['inventory_fund_id']);
        $amount = round((float) $data['amount'], 2);

        DB::transaction(function () use ($request, $invoice, $inventory, $fund, $data, $amount) {
            Payment::create([
                'receipt_no' => Serial::next('payments', 'receipt_no', 'RCP-'.date('Y').'-'),
                'invoice_id' => $invoice->id,
                'inventory_fund_id' => $fund->id,
                'amount' => $amount,
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'paid_on' => $data['paid_on'],
                'received_by' => $request->user()->id,
                'note' => $data['note'] ?? null,
            ]);

            $invoice->refreshTotals();
            $inventory->depositFund($fund, $amount);

            Transaction::create([
                'type' => 'income',
                'category' => 'Fees',
                'amount' => $amount,
                'date' => $data['paid_on'],
                'note' => $invoice->invoice_no.' · '.$invoice->student?->name.' · Fund: '.$fund->name,
                'created_by' => $request->user()->id,
            ]);
        });

        Activity::record(
            $request->user()->id,
            'payment.received',
            "Received {$amount} for {$invoice->invoice_no} → {$fund->name}",
            'success',
            $amount,
        );

        return back()->with('success', "Payment recorded and added to {$fund->name}.");
    }

    public function bulkCollect(Request $request, InventoryService $inventory): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer'],
            'inventory_fund_id' => ['required', 'exists:inventory_funds,id'],
            'method' => ['required', Rule::in(['cash', 'bank', 'bkash', 'nagad', 'card', 'other'])],
            'paid_on' => ['required', 'date'],
        ]);

        $fund = FeeFunds::resolve((int) $data['inventory_fund_id']);
        $invoices = Invoice::with('student:id,name')->whereIn('id', $data['ids'])->get();
        $collectedCount = 0;
        $totalAmount = 0.0;

        DB::transaction(function () use ($request, $invoices, $inventory, $fund, $data, &$collectedCount, &$totalAmount) {
            foreach ($invoices as $invoice) {
                $due = round((float) $invoice->due(), 2);
                if ($due <= 0) {
                    continue;
                }

                Payment::create([
                    'receipt_no' => Serial::next('payments', 'receipt_no', 'RCP-'.date('Y').'-'),
                    'invoice_id' => $invoice->id,
                    'inventory_fund_id' => $fund->id,
                    'amount' => $due,
                    'method' => $data['method'],
                    'paid_on' => $data['paid_on'],
                    'received_by' => $request->user()->id,
                ]);

                $invoice->refreshTotals();
                $inventory->depositFund($fund, $due);

                Transaction::create([
                    'type' => 'income',
                    'category' => 'Fees',
                    'amount' => $due,
                    'date' => $data['paid_on'],
                    'note' => $invoice->invoice_no.' · '.$invoice->student?->name.' · Fund: '.$fund->name,
                    'created_by' => $request->user()->id,
                ]);

                $collectedCount++;
                $totalAmount += $due;
            }
        });

        if ($collectedCount === 0) {
            return back()->with('info', 'Selected invoices are already paid.');
        }

        Activity::record(
            $request->user()->id,
            'payment.bulk_received',
            "Collected {$totalAmount} across {$collectedCount} invoice(s) → {$fund->name}",
            'success',
            $totalAmount,
        );

        return back()->with('success', "Collected {$collectedCount} invoice(s) into {$fund->name}.");
    }

    public function bulkDelete(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer'],
        ]);

        $count = Invoice::whereIn('id', $data['ids'])->delete();

        Activity::record($request->user()->id, 'invoice.bulk_deleted', "Deleted {$count} invoice(s)", 'warning');

        return back()->with('success', "{$count} invoice(s) deleted.");
    }

    public function restore(Request $request, int $invoice): RedirectResponse
    {
        $record = Invoice::onlyTrashed()->findOrFail($invoice);
        $record->restore();

        Activity::record($request->user()->id, 'invoice.restored', "Restored {$record->invoice_no}", 'success');

        return back()->with('success', 'Invoice restored.');
    }

    public function bulkReceipts(Request $request)
    {
        $ids = collect(explode(',', (string) $request->query('ids', '')))
            ->map(fn ($id) => (int) trim($id))
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values();

        $invoices = Invoice::with(['student:id,name,student_uid,school_class_id,roll_no', 'student.schoolClass:id,name', 'feeHead:id,name'])
            ->whereIn('id', $ids)
            ->get();

        $rows = $invoices->map(function (Invoice $inv) {
            $student = e($inv->student?->name ?? 'Student');
            $class = e($inv->student?->schoolClass?->name ?? '-');
            $roll = $inv->student?->roll_no ? ' · Roll '.$inv->student->roll_no : '';
            $title = e($inv->title);
            $invNo = e($inv->invoice_no);
            $amount = number_format((float) $inv->amount, 2);
            $paid = number_format((float) $inv->paid, 2);
            $due = number_format((float) $inv->due(), 2);

            return "<div style='border:1px solid #d7e3db;border-radius:8px;padding:16px;margin-bottom:16px;page-break-inside:avoid;'>
                <div style='display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;'>
                    <strong>{$invNo}</strong>
                    <span>{$title}</span>
                </div>
                <div style='font-size:14px;margin-bottom:8px;'>Student: <strong>{$student}</strong> ({$class}{$roll})</div>
                <div style='display:flex;gap:16px;font-size:14px;'>
                    <span>Amount: <strong>{$amount}</strong></span>
                    <span>Paid: <strong>{$paid}</strong></span>
                    <span>Due: <strong>{$due}</strong></span>
                </div>
            </div>";
        })->implode('');

        $html = "<!DOCTYPE html><html><head><meta charset='utf-8'><title>Bulk Receipts</title></head><body style='font-family:system-ui,sans-serif;max-width:780px;margin:24px auto;padding:0 16px;'>
            <div style='display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;'>
                <h2 style='margin:0;'>Fee Receipts</h2>
                <button onclick='window.print()' style='padding:8px 14px;cursor:pointer;'>Print</button>
            </div>
            {$rows}
        </body></html>";

        return response($html);
    }

    private function row(Invoice $i): array
    {
        return [
            'id' => $i->id,
            'invoice_no' => $i->invoice_no,
            'title' => $i->title,
            'period' => $i->period,
            'student_id' => $i->student_id,
            'student_name' => $i->student?->name,
            'student_uid' => $i->student?->student_uid,
            'class_name' => $i->student?->schoolClass?->name,
            'roll' => $i->student?->roll_no,
            'fee_head' => $i->feeHead?->name,
            'amount' => $i->amount,
            'discount' => $i->discount,
            'paid' => $i->paid,
            'due' => $i->due(),
            'due_on' => $i->due_on?->toDateString(),
            'status' => $i->status,
            'last_payment_id' => $i->payments()->latest('id')->value('id'),
        ];
    }
}
