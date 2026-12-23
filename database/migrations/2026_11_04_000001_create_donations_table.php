<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('name', 120);
            $table->string('phone', 20);
            $table->decimal('amount', 12, 2);
            $table->string('note', 300)->nullable();
            $table->string('status', 20)->default('pending');
            $table->foreignId('inventory_fund_id')->nullable()->constrained('inventory_funds')->nullOnDelete();
            $table->string('gateway', 20)->nullable();
            $table->string('tran_id', 40)->nullable()->unique();
            $table->string('bank_tran_id', 120)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::table('online_payments', function (Blueprint $table) {
            $table->foreignId('donation_id')->nullable()->after('admission_application_id')
                ->constrained('donations')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('online_payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('donation_id');
        });

        Schema::dropIfExists('donations');
    }
};
