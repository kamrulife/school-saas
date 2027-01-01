<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_sandbox_records', function (Blueprint $table) {
            $table->id();
            $table->string('demo_session_id', 120)->index();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('table_name', 120);
            $table->unsignedBigInteger('record_id');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['demo_session_id', 'school_id']);
            $table->index(['table_name', 'record_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_sandbox_records');
    }
};
