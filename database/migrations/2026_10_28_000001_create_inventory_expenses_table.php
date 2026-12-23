<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_expenses', function (Blueprint $table) {
            $table->id();
            $table->string('expense_no', 40)->unique();
            $table->foreignId('inventory_fund_id')->constrained('inventory_funds')->restrictOnDelete();
            $table->string('title', 160);
            $table->string('category', 80)->nullable();
            $table->decimal('amount', 14, 2);
            $table->string('method', 20); // cash | bank | bkash | nagad | rocket
            $table->string('reference', 80)->nullable();
            $table->date('spent_on');
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->timestamps();
            $table->index(['spent_on', 'inventory_fund_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_expenses');
    }
};
