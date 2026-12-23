<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ZKTeco / biometric clock punches. Kept separate from classroom `attendances`.
        Schema::create('device_attendances', function (Blueprint $table) {
            $table->id();
            $table->string('user_id', 40); // device PIN
            $table->string('device_sn', 80)->nullable();
            $table->date('date');
            $table->dateTime('clock_in')->nullable();
            $table->dateTime('clock_out')->nullable();
            $table->string('status', 20)->default('Present');
            $table->string('person_type', 20)->nullable(); // student | staff | unknown
            $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'date']);
            $table->index(['date', 'device_sn']);
            $table->index('student_id');
            $table->index('employee_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_attendances');
    }
};
