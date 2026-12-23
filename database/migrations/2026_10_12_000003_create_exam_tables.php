<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->foreignId('academic_session_id')->constrained('academic_sessions')->restrictOnDelete();
            $table->foreignId('school_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->decimal('full_marks', 6, 2)->default(100);
            $table->decimal('pass_marks', 6, 2)->default(33);
            $table->boolean('is_published')->default(false); // results visible in the student / parent portal
            $table->timestamps();
        });

        Schema::create('exam_marks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->decimal('marks', 6, 2)->nullable();
            $table->boolean('is_absent')->default(false);
            $table->timestamps();

            $table->unique(['exam_id', 'student_id', 'subject_id']);
        });

        // Grading scale by percentage, e.g. 80+ = A+ (5.00).
        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->string('name', 10)->unique();
            $table->decimal('min_percent', 5, 2);
            $table->decimal('point', 3, 2);
            $table->string('remark', 50)->nullable();
            $table->timestamps();
        });

        $now = now();
        DB::table('grades')->insert(collect([
            ['A+', 80, 5.00, 'Outstanding'],
            ['A', 70, 4.00, 'Excellent'],
            ['A-', 60, 3.50, 'Very good'],
            ['B', 50, 3.00, 'Good'],
            ['C', 40, 2.00, 'Satisfactory'],
            ['D', 33, 1.00, 'Pass'],
            ['F', 0, 0.00, 'Fail'],
        ])->map(fn ($g) => ['name' => $g[0], 'min_percent' => $g[1], 'point' => $g[2], 'remark' => $g[3], 'created_at' => $now, 'updated_at' => $now])->all());
    }

    public function down(): void
    {
        Schema::dropIfExists('grades');
        Schema::dropIfExists('exam_marks');
        Schema::dropIfExists('exams');
    }
};
