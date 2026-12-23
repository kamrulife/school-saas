<?php

namespace App\Http\Controllers;

use App\Models\InventoryDistribution;
use App\Models\InventoryItem;
use App\Models\InventoryStock;
use App\Models\InventoryWarehouse;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class InventoryDistributionController extends Controller
{
    public function index(): Response
    {
        $rows = InventoryDistribution::query()
            ->with(['warehouse:id,name', 'items'])
            ->latest('issued_on')
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(fn (InventoryDistribution $d) => [
                'id' => $d->id,
                'issue_no' => $d->issue_no,
                'warehouse' => $d->warehouse?->name,
                'issued_on' => $d->issued_on?->toDateString(),
                'recipient_type' => $d->recipient_type,
                'recipient_name' => $d->recipient_name,
                'lines' => $d->items->count(),
                'qty' => (float) $d->items->sum('quantity'),
                'note' => $d->note,
            ]);

        $stocks = InventoryStock::query()
            ->with(['item:id,name,unit', 'warehouse:id,name'])
            ->where('quantity', '>', 0)
            ->get()
            ->map(fn (InventoryStock $s) => [
                'inventory_item_id' => $s->inventory_item_id,
                'inventory_warehouse_id' => $s->inventory_warehouse_id,
                'item' => $s->item?->name,
                'unit' => $s->item?->unit,
                'warehouse' => $s->warehouse?->name,
                'quantity' => (float) $s->quantity,
            ]);

        return Inertia::render('Admin/Inventory/Distributions', [
            'rows' => $rows,
            'stocks' => $stocks,
            'warehouses' => InventoryWarehouse::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'items' => InventoryItem::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'unit']),
        ]);
    }

    public function store(Request $request, InventoryService $inventory): RedirectResponse
    {
        $data = $request->validate([
            'inventory_warehouse_id' => ['required', 'exists:inventory_warehouses,id'],
            'issued_on' => ['required', 'date'],
            'recipient_type' => ['required', Rule::in(['student', 'employee', 'department', 'other'])],
            'recipient_id' => ['nullable', 'integer'],
            'recipient_name' => ['required', 'string', 'max:160'],
            'note' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.inventory_item_id' => ['required', 'exists:inventory_items,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
        ]);

        $inventory->createDistribution($data, (int) $request->user()->id);

        return back()->with('success', 'Items distributed. Stock reduced.');
    }
}
