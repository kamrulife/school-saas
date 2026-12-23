<?php

namespace App\Http\Controllers;

use App\Models\InventoryExpense;
use App\Models\InventoryFund;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class InventoryExpenseController extends Controller
{
    public function index(): Response
    {
        $rows = InventoryExpense::query()
            ->with(['fund:id,name'])
            ->latest('spent_on')
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(fn (InventoryExpense $e) => [
                'id' => $e->id,
                'expense_no' => $e->expense_no,
                'title' => $e->title,
                'category' => $e->category,
                'amount' => (float) $e->amount,
                'method' => $e->method,
                'reference' => $e->reference,
                'spent_on' => $e->spent_on?->toDateString(),
                'note' => $e->note,
                'fund' => $e->fund?->name,
                'fund_id' => $e->inventory_fund_id,
            ]);

        return Inertia::render('Admin/Inventory/Expenses', [
            'rows' => $rows,
            'funds' => InventoryFund::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'balance']),
            'methods' => InventoryService::PAYMENT_METHODS,
        ]);
    }

    public function store(Request $request, InventoryService $inventory): RedirectResponse
    {
        $data = $request->validate([
            'inventory_fund_id' => ['required', 'exists:inventory_funds,id'],
            'title' => ['required', 'string', 'max:160'],
            'category' => ['nullable', 'string', 'max:80'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', Rule::in(InventoryService::PAYMENT_METHODS)],
            'reference' => ['nullable', 'string', 'max:80'],
            'spent_on' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $inventory->createExpense($data, (int) $request->user()->id);

        return back()->with('success', 'Expense recorded and fund balance updated.');
    }
}
