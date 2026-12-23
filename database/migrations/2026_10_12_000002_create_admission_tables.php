<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Online admission applications submitted from the public form.
        Schema::create('admission_applications', function (Blueprint $table) {
            $table->id();
            $table->string('ref_no', 20)->unique();
            $table->string('name', 120);
            $table->string('name_bn', 120)->nullable();
            $table->string('gender', 10);
            $table->date('date_of_birth');
            $table->string('blood_group', 5)->nullable();
            $table->string('religion', 30)->nullable();
            $table->string('birth_certificate_no', 30)->nullable();
            $table->string('photo')->nullable();
            $table->string('father_name', 120);
            $table->string('father_phone', 20);
            $table->string('mother_name', 120)->nullable();
            $table->string('mother_phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('present_address')->nullable();
            $table->string('previous_school', 160)->nullable();
            $table->string('previous_class', 50)->nullable();
            $table->foreignId('school_class_id')->constrained('school_classes')->restrictOnDelete();
            $table->string('status', 20)->default('pending'); // pending | approved | rejected
            $table->text('remarks')->nullable();
            $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index('status');
        });

        // History of class changes (promotion), so nothing is lost when students move up.
        Schema::create('student_promotions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_session_id')->nullable()->constrained('academic_sessions')->nullOnDelete();
            $table->foreignId('from_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
            $table->foreignId('from_section_id')->nullable()->constrained('sections')->nullOnDelete();
            $table->unsignedInteger('from_roll')->nullable();
            $table->foreignId('to_session_id')->nullable()->constrained('academic_sessions')->nullOnDelete();
            $table->foreignId('to_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
            $table->foreignId('to_section_id')->nullable()->constrained('sections')->nullOnDelete();
            $table->foreignId('promoted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_promotions');
        Schema::dropIfExists('admission_applications');
    }
};
