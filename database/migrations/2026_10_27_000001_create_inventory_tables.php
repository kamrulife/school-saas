<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('company', 160)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 120)->nullable();
            $table->string('address', 255)->nullable();
            $table->text('note')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('inventory_warehouses', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('code', 30)->nullable()->unique();
            $table->string('location', 160)->nullable();
            $table->text('note')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('inventory_funds', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->decimal('balance', 14, 2)->default(0);
            $table->text('note')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 40)->nullable()->unique();
            $table->string('name', 160);
            $table->string('category', 80)->nullable();
            $table->string('unit', 30)->default('pcs');
            $table->decimal('reorder_level', 12, 2)->default(0);
            $table->decimal('last_cost', 12, 2)->default(0);
            $table->text('note')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('inventory_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->foreignId('inventory_warehouse_id')->constrained('inventory_warehouses')->cascadeOnDelete();
            $table->decimal('quantity', 14, 2)->default(0);
            $table->timestamps();
            $table->unique(['inventory_item_id', 'inventory_warehouse_id'], 'inv_stock_item_wh_unique');
        });

        Schema::create('inventory_purchases', function (Blueprint $table) {
            $table->id();
            $table->string('bill_no', 40)->unique();
            $table->foreignId('inventory_supplier_id')->constrained('inventory_suppliers')->restrictOnDelete();
            $table->foreignId('inventory_warehouse_id')->constrained('inventory_warehouses')->restrictOnDelete();
            $table->date('purchased_on');
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('discount', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->decimal('paid', 14, 2)->default(0);
            $table->decimal('due', 14, 2)->default(0);
            $table->string('status', 20)->default('unpaid'); // unpaid | partial | paid
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['purchased_on', 'status']);
        });

        Schema::create('inventory_purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_purchase_id')->constrained('inventory_purchases')->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->restrictOnDelete();
            $table->decimal('quantity', 14, 2);
            $table->decimal('unit_cost', 14, 2);
            $table->decimal('line_total', 14, 2);
            $table->timestamps();
        });

        Schema::create('inventory_purchase_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_purchase_id')->constrained('inventory_purchases')->cascadeOnDelete();
            $table->foreignId('inventory_fund_id')->constrained('inventory_funds')->restrictOnDelete();
            $table->decimal('amount', 14, 2);
            $table->string('method', 20); // cash | bank | bkash | nagad | rocket
            $table->string('reference', 80)->nullable();
            $table->date('paid_on');
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->timestamps();
            $table->index('paid_on');
        });

        Schema::create('inventory_distributions', function (Blueprint $table) {
            $table->id();
            $table->string('issue_no', 40)->unique();
            $table->foreignId('inventory_warehouse_id')->constrained('inventory_warehouses')->restrictOnDelete();
            $table->date('issued_on');
            $table->string('recipient_type', 30)->default('other'); // student | employee | department | other
            $table->unsignedBigInteger('recipient_id')->nullable();
            $table->string('recipient_name', 160);
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('issued_on');
        });

        Schema::create('inventory_distribution_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_distribution_id')->constrained('inventory_distributions')->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->restrictOnDelete();
            $table->decimal('quantity', 14, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_distribution_items');
        Schema::dropIfExists('inventory_distributions');
        Schema::dropIfExists('inventory_purchase_payments');
        Schema::dropIfExists('inventory_purchase_items');
        Schema::dropIfExists('inventory_purchases');
        Schema::dropIfExists('inventory_stocks');
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('inventory_funds');
        Schema::dropIfExists('inventory_warehouses');
        Schema::dropIfExists('inventory_suppliers');
    }
};
