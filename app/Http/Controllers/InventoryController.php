<?php

namespace App\Http\Controllers;

use App\Models\InventoryFund;
use App\Models\InventoryItem;
use App\Models\InventoryPurchase;
use App\Models\InventoryStock;
use App\Models\InventorySupplier;
use App\Models\InventoryWarehouse;
use App\Services\ImageOptimizer;
use App\Services\InventoryService;
use App\Support\FeeFunds;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class InventoryController extends Controller
{
    public function index(): Response
    {
        $stockRows = InventoryStock::query()
            ->with(['item:id,name,sku,unit,category,reorder_level', 'warehouse:id,name'])
            ->orderByDesc('quantity')
            ->limit(100)
            ->get()
            ->map(fn (InventoryStock $s) => [
                'id' => $s->id,
                'item' => $s->item?->name,
                'sku' => $s->item?->sku,
                'unit' => $s->item?->unit,
                'category' => $s->item?->category,
                'warehouse' => $s->warehouse?->name,
                'quantity' => (float) $s->quantity,
                'reorder_level' => (float) ($s->item?->reorder_level ?? 0),
                'low' => (float) $s->quantity <= (float) ($s->item?->reorder_level ?? 0),
            ]);

        $lowCount = $stockRows->where('low', true)->count();
        $purchaseDue = (float) InventoryPurchase::query()->whereIn('status', ['unpaid', 'partial'])->sum('due');

        return Inertia::render('Admin/Inventory/Index', [
            'stats' => [
                ['label' => 'Items', 'value' => InventoryItem::query()->count()],
                ['label' => 'Warehouses', 'value' => InventoryWarehouse::query()->where('is_active', true)->count()],
                ['label' => 'Suppliers', 'value' => InventorySupplier::query()->where('is_active', true)->count()],
                ['label' => 'Fund balance', 'value' => (float) InventoryFund::query()->sum('balance'), 'money' => true],
                ['label' => 'Purchase due', 'value' => $purchaseDue, 'money' => true],
                ['label' => 'Low stock lines', 'value' => $lowCount],
            ],
            'stocks' => $stockRows,
            'funds' => InventoryFund::query()->orderBy('name')->get(['id', 'name', 'balance', 'is_active']),
        ]);
    }

    public function masters(): Response
    {
        return Inertia::render('Admin/Inventory/Masters', [
            'items' => InventoryItem::query()->withSum('stocks', 'quantity')->latest()->limit(200)->get()->map(fn (InventoryItem $i) => [
                'id' => $i->id,
                'sku' => $i->sku,
                'name' => $i->name,
                'category' => $i->category,
                'unit' => $i->unit,
                'reorder_level' => (float) $i->reorder_level,
                'last_cost' => (float) $i->last_cost,
                'stock_qty' => (float) ($i->stocks_sum_quantity ?? 0),
                'is_active' => $i->is_active,
                'note' => $i->note,
                'photo_url' => $i->photoUrl(),
            ]),
            'suppliers' => InventorySupplier::query()->latest()->limit(200)->get(),
            'warehouses' => InventoryWarehouse::query()->latest()->limit(100)->get(),
            'funds' => InventoryFund::query()->latest()->limit(50)->get(),
            'fee_collection_fund_id' => FeeFunds::defaultId(),
        ]);
    }

    public function storeItem(Request $request, ImageOptimizer $optimizer): RedirectResponse
    {
        $data = $request->validate([
            'sku' => ['nullable', 'string', 'max:40', 'unique:inventory_items,sku'],
            'name' => ['required', 'string', 'max:160'],
            'category' => ['nullable', 'string', 'max:80'],
            'unit' => ['required', 'string', 'max:30'],
            'reorder_level' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        unset($data['photo']);
        $item = InventoryItem::create($data + ['is_active' => $data['is_active'] ?? true]);

        if ($path = $this->storeItemPhoto($request, $optimizer)) {
            $item->update(['photo' => $path]);
        }

        return back()->with('success', 'Item saved.');
    }

    public function updateItem(Request $request, InventoryItem $item, ImageOptimizer $optimizer): RedirectResponse
    {
        $data = $request->validate([
            'sku' => ['nullable', 'string', 'max:40', Rule::unique('inventory_items', 'sku')->ignore($item->id)],
            'name' => ['required', 'string', 'max:160'],
            'category' => ['nullable', 'string', 'max:80'],
            'unit' => ['required', 'string', 'max:30'],
            'reorder_level' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        unset($data['photo']);
        $item->update($data);

        if ($path = $this->storeItemPhoto($request, $optimizer)) {
            if ($item->photo && Storage::disk('inventory')->exists($item->photo)) {
                Storage::disk('inventory')->delete($item->photo);
            }
            $item->update(['photo' => $path]);
        }

        return back()->with('success', 'Item updated.');
    }

    public function destroyItem(InventoryItem $item): RedirectResponse
    {
        if ($item->stocks()->where('quantity', '>', 0)->exists()) {
            return back()->with('error', 'Cannot delete an item that still has stock.');
        }

        if ($item->photo && Storage::disk('inventory')->exists($item->photo)) {
            Storage::disk('inventory')->delete($item->photo);
        }

        $item->delete();

        return back()->with('success', 'Item deleted.');
    }

    private function storeItemPhoto(Request $request, ImageOptimizer $optimizer): ?string
    {
        if (! $request->hasFile('photo')) {
            return null;
        }

        try {
            $contents = $optimizer->toWebp($request->file('photo'), 200 * 1024, 800, square: false);
        } catch (RuntimeException) {
            throw ValidationException::withMessages(['photo' => 'This image could not be processed. Try a different file.']);
        }

        $name = 'item-'.bin2hex(random_bytes(8)).'.webp';
        Storage::disk('inventory')->put($name, $contents);

        return $name;
    }

    public function storeSupplier(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        InventorySupplier::create($data + ['is_active' => $data['is_active'] ?? true]);

        return back()->with('success', 'Supplier saved.');
    }

    public function updateSupplier(Request $request, InventorySupplier $supplier): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $supplier->update($data);

        return back()->with('success', 'Supplier updated.');
    }

    public function destroySupplier(InventorySupplier $supplier): RedirectResponse
    {
        if ($supplier->purchases()->exists()) {
            return back()->with('error', 'Supplier has purchases and cannot be deleted.');
        }
        $supplier->delete();

        return back()->with('success', 'Supplier deleted.');
    }

    public function storeWarehouse(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:30', 'unique:inventory_warehouses,code'],
            'location' => ['nullable', 'string', 'max:160'],
            'note' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        InventoryWarehouse::create($data + ['is_active' => $data['is_active'] ?? true]);

        return back()->with('success', 'Warehouse saved.');
    }

    public function updateWarehouse(Request $request, InventoryWarehouse $warehouse): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:30', Rule::unique('inventory_warehouses', 'code')->ignore($warehouse->id)],
            'location' => ['nullable', 'string', 'max:160'],
            'note' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $warehouse->update($data);

        return back()->with('success', 'Warehouse updated.');
    }

    public function destroyWarehouse(InventoryWarehouse $warehouse): RedirectResponse
    {
        if ($warehouse->stocks()->where('quantity', '>', 0)->exists()) {
            return back()->with('error', 'Warehouse still has stock.');
        }
        $warehouse->delete();

        return back()->with('success', 'Warehouse deleted.');
    }

    public function storeFund(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'balance' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        InventoryFund::create([
            'name' => $data['name'],
            'balance' => (float) ($data['balance'] ?? 0),
            'note' => $data['note'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ]);

        return back()->with('success', 'Fund created.');
    }

    public function updateFund(Request $request, InventoryFund $fund): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $fund->update($data);

        return back()->with('success', 'Fund updated.');
    }

    public function depositFund(Request $request, InventoryFund $fund, InventoryService $inventory): RedirectResponse
    {
        $data = $request->validate(['amount' => ['required', 'numeric', 'min:0.01']]);
        $inventory->depositFund($fund, (float) $data['amount']);

        return back()->with('success', 'Fund topped up.');
    }

    public function setFeeCollectionFund(InventoryFund $fund): RedirectResponse
    {
        if (! $fund->is_active) {
            throw ValidationException::withMessages(['fund' => 'Activate the fund before using it for fee collection.']);
        }

        FeeFunds::setDefault($fund);

        return back()->with('success', "{$fund->name} is now the default fee collection fund.");
    }
}
