<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountsController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $from = $request->query('from', date('Y-m-01'));
        $to = $request->query('to', date('Y-m-t'));

        $fees = (float) Payment::whereBetween('paid_on', [$from, $to])->sum('amount');
        $otherIncome = (float) Transaction::where('type', 'income')->where('category', '!=', 'Fees')->whereBetween('date', [$from, $to])->sum('amount');
        $expense = (float) Transaction::where('type', 'expense')->whereBetween('date', [$from, $to])->sum('amount');
        $outstanding = Invoice::whereIn('status', ['unpaid', 'partial'])->get()->sum(fn (Invoice $i) => $i->due());

        $recent = Transaction::orderByDesc('date')->orderByDesc('id')->limit(12)->get()->map(fn (Transaction $t) => [
            'id' => $t->id,
            'date' => $t->date?->toDateString(),
            'type' => $t->type,
            'category' => $t->category,
            'amount' => $t->amount,
            'note' => $t->note,
        ]);

        return Inertia::render('Admin/Accounts/Index', [
            'filters' => ['from' => $from, 'to' => $to],
            'stats' => [
                ['label' => 'Fee collection', 'value' => $fees, 'type' => 'money'],
                ['label' => 'Other income', 'value' => $otherIncome, 'type' => 'money'],
                ['label' => 'Expenses', 'value' => $expense, 'type' => 'money'],
                ['label' => 'Net', 'value' => $fees + $otherIncome - $expense, 'type' => 'money'],
                ['label' => 'Outstanding fees', 'value' => (float) $outstanding, 'type' => 'money'],
            ],
            'recent' => $recent,
        ]);
    }
}
