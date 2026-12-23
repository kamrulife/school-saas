<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_fees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
            $table->foreignId('fee_head_id')->constrained('fee_heads')->cascadeOnDelete();
            $table->decimal('amount', 12, 2)->default(0);
            $table->unsignedTinyInteger('charge_day')->default(10);
            $table->timestamps();

            $table->unique(['school_class_id', 'fee_head_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_fees');
    }
};
