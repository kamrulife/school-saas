<?php

namespace App\Services;

use App\Models\InventoryDistribution;
use App\Models\InventoryDistributionItem;
use App\Models\InventoryExpense;
use App\Models\InventoryFund;
use App\Models\InventoryItem;
use App\Models\InventoryPurchase;
use App\Models\InventoryPurchaseItem;
use App\Models\InventoryPurchasePayment;
use App\Models\InventoryStock;
use App\Models\Transaction;
use App\Support\Serial;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    public const PAYMENT_METHODS = ['cash', 'bank', 'bkash', 'nagad', 'rocket'];

    public function adjustStock(int $itemId, int $warehouseId, float $delta): InventoryStock
    {
        $stock = InventoryStock::query()->firstOrCreate(
            ['inventory_item_id' => $itemId, 'inventory_warehouse_id' => $warehouseId],
            ['quantity' => 0],
        );

        $next = round((float) $stock->quantity + $delta, 2);
        if ($next < -0.0001) {
            $item = InventoryItem::query()->find($itemId);
            throw ValidationException::withMessages([
                'items' => 'Not enough stock for '.($item?->name ?? 'item').'. Available: '.$stock->quantity.'.',
            ]);
        }

        $stock->update(['quantity' => max(0, $next)]);

        return $stock->fresh();
    }

    public function createPurchase(array $data, int $userId): InventoryPurchase
    {
        return DB::transaction(function () use ($data, $userId) {
            $lines = $data['items'];
            $subtotal = 0.0;
            foreach ($lines as $line) {
                $subtotal += round((float) $line['quantity'] * (float) $line['unit_cost'], 2);
            }
            $discount = round((float) ($data['discount'] ?? 0), 2);
            $total = max(0, round($subtotal - $discount, 2));

            $purchase = InventoryPurchase::create([
                'bill_no' => Serial::next('inventory_purchases', 'bill_no', 'PUR-'.date('y'), 4),
                'inventory_supplier_id' => $data['inventory_supplier_id'],
                'inventory_warehouse_id' => $data['inventory_warehouse_id'],
                'purchased_on' => $data['purchased_on'],
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'paid' => 0,
                'due' => $total,
                'status' => $total <= 0 ? 'paid' : 'unpaid',
                'note' => $data['note'] ?? null,
                'created_by' => $userId,
            ]);

            foreach ($lines as $line) {
                $qty = (float) $line['quantity'];
                $cost = (float) $line['unit_cost'];
                InventoryPurchaseItem::create([
                    'inventory_purchase_id' => $purchase->id,
                    'inventory_item_id' => $line['inventory_item_id'],
                    'quantity' => $qty,
                    'unit_cost' => $cost,
                    'line_total' => round($qty * $cost, 2),
                ]);

                $this->adjustStock((int) $line['inventory_item_id'], (int) $data['inventory_warehouse_id'], $qty);
                InventoryItem::query()->whereKey($line['inventory_item_id'])->update(['last_cost' => $cost]);
            }

            return $purchase->fresh(['items', 'supplier', 'warehouse']);
        });
    }

    public function payPurchase(InventoryPurchase $purchase, array $data, int $userId): InventoryPurchasePayment
    {
        return DB::transaction(function () use ($purchase, $data, $userId) {
            $purchase->refresh();
            $amount = round((float) $data['amount'], 2);
            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Payment amount must be greater than zero.']);
            }
            if ($amount > (float) $purchase->due + 0.0001) {
                throw ValidationException::withMessages(['amount' => 'Amount cannot exceed due ('.$purchase->due.').']);
            }

            $fund = InventoryFund::query()->lockForUpdate()->findOrFail($data['inventory_fund_id']);
            if (! $fund->is_active) {
                throw ValidationException::withMessages(['inventory_fund_id' => 'This fund is inactive.']);
            }
            if ((float) $fund->balance + 0.0001 < $amount) {
                throw ValidationException::withMessages([
                    'inventory_fund_id' => 'Insufficient fund balance. Available: '.$fund->balance.'.',
                ]);
            }

            $fund->update(['balance' => round((float) $fund->balance - $amount, 2)]);

            $txn = Transaction::create([
                'type' => 'expense',
                'category' => 'Inventory purchase',
                'amount' => $amount,
                'date' => $data['paid_on'],
                'note' => trim('Purchase '.$purchase->bill_no.' · '.$data['method'].(! empty($data['reference']) ? ' · '.$data['reference'] : '')),
                'created_by' => $userId,
            ]);

            $payment = InventoryPurchasePayment::create([
                'inventory_purchase_id' => $purchase->id,
                'inventory_fund_id' => $fund->id,
                'amount' => $amount,
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'paid_on' => $data['paid_on'],
                'note' => $data['note'] ?? null,
                'created_by' => $userId,
                'transaction_id' => $txn->id,
            ]);

            $paid = round((float) $purchase->paid + $amount, 2);
            $due = max(0, round((float) $purchase->total - $paid, 2));
            $purchase->update([
                'paid' => $paid,
                'due' => $due,
                'status' => $due <= 0 ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid'),
            ]);

            return $payment;
        });
    }

    public function createDistribution(array $data, int $userId): InventoryDistribution
    {
        return DB::transaction(function () use ($data, $userId) {
            $distribution = InventoryDistribution::create([
                'issue_no' => Serial::next('inventory_distributions', 'issue_no', 'ISS-'.date('y'), 4),
                'inventory_warehouse_id' => $data['inventory_warehouse_id'],
                'issued_on' => $data['issued_on'],
                'recipient_type' => $data['recipient_type'],
                'recipient_id' => $data['recipient_id'] ?? null,
                'recipient_name' => $data['recipient_name'],
                'note' => $data['note'] ?? null,
                'created_by' => $userId,
            ]);

            foreach ($data['items'] as $line) {
                $qty = (float) $line['quantity'];
                InventoryDistributionItem::create([
                    'inventory_distribution_id' => $distribution->id,
                    'inventory_item_id' => $line['inventory_item_id'],
                    'quantity' => $qty,
                ]);
                $this->adjustStock((int) $line['inventory_item_id'], (int) $data['inventory_warehouse_id'], -$qty);
            }

            return $distribution->fresh(['items.item', 'warehouse']);
        });
    }

    public function depositFund(InventoryFund $fund, float $amount): InventoryFund
    {
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Deposit must be greater than zero.']);
        }

        return DB::transaction(function () use ($fund, $amount) {
            $locked = InventoryFund::query()->lockForUpdate()->findOrFail($fund->id);
            $locked->update(['balance' => round((float) $locked->balance + $amount, 2)]);

            return $locked->fresh();
        });
    }

    public function createExpense(array $data, int $userId): InventoryExpense
    {
        return DB::transaction(function () use ($data, $userId) {
            $amount = round((float) $data['amount'], 2);
            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Expense amount must be greater than zero.']);
            }

            $fund = InventoryFund::query()->lockForUpdate()->findOrFail($data['inventory_fund_id']);
            if (! $fund->is_active) {
                throw ValidationException::withMessages(['inventory_fund_id' => 'This fund is inactive.']);
            }
            if ((float) $fund->balance + 0.0001 < $amount) {
                throw ValidationException::withMessages([
                    'inventory_fund_id' => 'Insufficient fund balance. Available: '.$fund->balance.'.',
                ]);
            }

            $fund->update(['balance' => round((float) $fund->balance - $amount, 2)]);

            $txn = Transaction::create([
                'type' => 'expense',
                'category' => $data['category'] ?: 'Inventory expense',
                'amount' => $amount,
                'date' => $data['spent_on'],
                'note' => trim($data['title'].' · '.$data['method'].(! empty($data['reference']) ? ' · '.$data['reference'] : '')),
                'created_by' => $userId,
            ]);

            return InventoryExpense::create([
                'expense_no' => Serial::next('inventory_expenses', 'expense_no', 'EXP-'.date('y'), 4),
                'inventory_fund_id' => $fund->id,
                'title' => $data['title'],
                'category' => $data['category'] ?? null,
                'amount' => $amount,
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'spent_on' => $data['spent_on'],
                'note' => $data['note'] ?? null,
                'created_by' => $userId,
                'transaction_id' => $txn->id,
            ])->fresh(['fund:id,name,balance']);
        });
    }
}
