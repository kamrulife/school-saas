<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('name', 120);
            $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
            $table->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->date('test_on');
            $table->decimal('full_marks', 6, 2)->default(20);
            $table->decimal('pass_marks', 6, 2)->default(8);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_class_id', 'test_on']);
        });

        Schema::create('class_test_marks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_test_id')->constrained('class_tests')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->decimal('marks', 6, 2)->nullable();
            $table->boolean('is_absent')->default(false);
            $table->timestamps();

            $table->unique(['class_test_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_test_marks');
        Schema::dropIfExists('class_tests');
    }
};
