<?php

namespace App\Http\Controllers;

use App\Models\InventoryFund;
use App\Models\InventoryItem;
use App\Models\InventoryPurchase;
use App\Models\InventorySupplier;
use App\Models\InventoryWarehouse;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class InventoryPurchaseController extends Controller
{
    public function index(): Response
    {
        $rows = InventoryPurchase::query()
            ->with(['supplier:id,name', 'warehouse:id,name'])
            ->latest('purchased_on')
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(fn (InventoryPurchase $p) => $this->card($p));

        return Inertia::render('Admin/Inventory/Purchases', [
            'rows' => $rows,
            'lookups' => $this->lookups(),
            'methods' => InventoryService::PAYMENT_METHODS,
        ]);
    }

    public function show(InventoryPurchase $purchase): Response
    {
        $purchase->load([
            'supplier:id,name,phone,company',
            'warehouse:id,name',
            'items.item:id,name,sku,unit',
            'payments.fund:id,name',
        ]);

        return Inertia::render('Admin/Inventory/PurchaseShow', [
            'purchase' => [
                ...$this->card($purchase),
                'subtotal' => (float) $purchase->subtotal,
                'discount' => (float) $purchase->discount,
                'note' => $purchase->note,
                'supplier_phone' => $purchase->supplier?->phone,
                'supplier_company' => $purchase->supplier?->company,
                'items' => $purchase->items->map(fn ($line) => [
                    'id' => $line->id,
                    'item' => $line->item?->name,
                    'sku' => $line->item?->sku,
                    'unit' => $line->item?->unit,
                    'quantity' => (float) $line->quantity,
                    'unit_cost' => (float) $line->unit_cost,
                    'line_total' => (float) $line->line_total,
                ]),
                'payments' => $purchase->payments->sortByDesc('id')->values()->map(fn ($pay) => [
                    'id' => $pay->id,
                    'amount' => (float) $pay->amount,
                    'method' => $pay->method,
                    'reference' => $pay->reference,
                    'paid_on' => $pay->paid_on?->toDateString(),
                    'fund' => $pay->fund?->name,
                    'note' => $pay->note,
                ]),
            ],
            'funds' => InventoryFund::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'balance']),
            'methods' => InventoryService::PAYMENT_METHODS,
        ]);
    }

    public function store(Request $request, InventoryService $inventory): RedirectResponse
    {
        $data = $request->validate([
            'inventory_supplier_id' => ['required', 'exists:inventory_suppliers,id'],
            'inventory_warehouse_id' => ['required', 'exists:inventory_warehouses,id'],
            'purchased_on' => ['required', 'date'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.inventory_item_id' => ['required', 'exists:inventory_items,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
        ]);

        $purchase = $inventory->createPurchase($data, (int) $request->user()->id);

        return redirect()
            ->route('inventory.purchases.show', $purchase)
            ->with('success', 'Purchase recorded. Stock increased. Pay from a fund when ready.');
    }

    public function pay(Request $request, InventoryPurchase $purchase, InventoryService $inventory): RedirectResponse
    {
        if ($purchase->status === 'paid' || (float) $purchase->due <= 0) {
            return back()->with('error', 'This purchase is already fully paid.');
        }

        $data = $request->validate([
            'inventory_fund_id' => ['required', 'exists:inventory_funds,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', Rule::in(InventoryService::PAYMENT_METHODS)],
            'reference' => ['nullable', 'string', 'max:80'],
            'paid_on' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
            'pay_full' => ['sometimes', 'boolean'],
        ]);

        if (! empty($data['pay_full'])) {
            $data['amount'] = (float) $purchase->due;
        }

        $inventory->payPurchase($purchase, $data, (int) $request->user()->id);

        return back()->with('success', 'Payment recorded. Fund balance updated.');
    }

    /** @return array<string, mixed> */
    private function card(InventoryPurchase $p): array
    {
        return [
            'id' => $p->id,
            'bill_no' => $p->bill_no,
            'supplier' => $p->supplier?->name,
            'warehouse' => $p->warehouse?->name,
            'purchased_on' => $p->purchased_on?->toDateString(),
            'total' => (float) $p->total,
            'paid' => (float) $p->paid,
            'due' => (float) $p->due,
            'status' => $p->status,
        ];
    }

    /** @return array<string, mixed> */
    private function lookups(): array
    {
        return [
            'suppliers' => InventorySupplier::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'warehouses' => InventoryWarehouse::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'items' => InventoryItem::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'sku', 'unit', 'last_cost']),
            'funds' => InventoryFund::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'balance']),
        ];
    }
}
