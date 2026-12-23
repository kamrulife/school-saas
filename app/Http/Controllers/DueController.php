<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\SmsService;
use App\Support\Lookups;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DueController extends Controller
{
    public function index(Request $request): Response
    {
        $classId = (int) $request->query('class_id');

        $invoices = Invoice::with(['student:id,name,student_uid,school_class_id,father_phone', 'student.schoolClass:id,name'])
            ->whereIn('status', ['unpaid', 'partial'])
            ->when($classId, fn ($q) => $q->whereHas('student', fn ($s) => $s->where('school_class_id', $classId)))
            ->latest()
            ->limit(300)
            ->get();

        return Inertia::render('Admin/Dues/Index', [
            'rows' => $invoices->map(fn (Invoice $i) => [
                'id' => $i->id,
                'invoice_no' => $i->invoice_no,
                'title' => $i->title,
                'student_id' => $i->student_id,
                'student_name' => $i->student?->name,
                'student_uid' => $i->student?->student_uid,
                'class_name' => $i->student?->schoolClass?->name,
                'phone' => $i->student?->guardianPhone() ?? $i->student?->father_phone,
                'due' => $i->due(),
                'status' => $i->status,
            ])->values(),
            'lookups' => Lookups::many(['classes']),
            'filters' => ['class_id' => $classId ?: ''],
            'total' => round($invoices->sum(fn (Invoice $i) => $i->due()), 2),
        ]);
    }

    public function sms(Request $request, SmsService $sms): RedirectResponse
    {
        $data = $request->validate([
            'invoice_ids' => ['required', 'array', 'min:1'],
            'invoice_ids.*' => ['exists:invoices,id'],
        ]);

        $sent = 0;

        foreach (Invoice::with('student')->whereIn('id', $data['invoice_ids'])->get() as $invoice) {
            $phone = $invoice->student?->guardianPhone();
            if (! $phone) {
                continue;
            }

            $sms->send(
                $phone,
                "Due reminder: {$invoice->student?->name} has {$invoice->due()} outstanding on {$invoice->invoice_no}.",
                'due',
                $invoice->student_id,
                $request->user()->id,
            );
            $sent++;
        }

        return back()->with('success', "{$sent} due SMS saved to the outbox.");
    }
}
