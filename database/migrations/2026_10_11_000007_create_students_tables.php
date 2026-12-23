<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('student_uid', 20)->nullable()->unique(); // generated after insert, e.g. 2600001

            // Personal
            $table->string('name', 120);
            $table->string('name_bn', 120)->nullable();
            $table->string('photo')->nullable();
            $table->string('gender', 10);
            $table->date('date_of_birth');
            $table->string('blood_group', 5)->nullable();
            $table->string('religion', 30)->nullable();
            $table->string('birth_certificate_no', 30)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('present_address')->nullable();
            $table->string('permanent_address')->nullable();
            $table->text('medical_notes')->nullable();

            // Parents / guardian
            $table->string('father_name', 120)->nullable();
            $table->string('father_nid', 20)->nullable();
            $table->string('father_phone', 20)->nullable();
            $table->string('father_occupation', 80)->nullable();
            $table->string('mother_name', 120)->nullable();
            $table->string('mother_nid', 20)->nullable();
            $table->string('mother_phone', 20)->nullable();
            $table->string('mother_occupation', 80)->nullable();
            $table->string('guardian_name', 120)->nullable();
            $table->string('guardian_relation', 50)->nullable();
            $table->string('guardian_phone', 20)->nullable();

            // Emergency contact
            $table->string('emergency_name', 120)->nullable();
            $table->string('emergency_relation', 50)->nullable();
            $table->string('emergency_phone', 20);

            // Previous school history
            $table->string('previous_school', 160)->nullable();
            $table->string('previous_class', 50)->nullable();
            $table->string('previous_year', 10)->nullable();
            $table->string('previous_result', 50)->nullable();
            $table->string('previous_tc_no', 50)->nullable();
            $table->text('previous_notes')->nullable();

            // Academic placement
            $table->foreignId('academic_session_id')->constrained('academic_sessions')->restrictOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->restrictOnDelete();
            $table->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete();
            $table->foreignId('shift_id')->nullable()->constrained('shifts')->nullOnDelete();
            $table->unsignedInteger('roll_no')->nullable();
            $table->date('admitted_on')->nullable();
            $table->string('status', 20)->default('active'); // active | inactive | transferred | passed_out

            $table->timestamps();

            $table->index(['academic_session_id', 'school_class_id', 'section_id']);
            $table->index('status');
            $table->index('name');
        });

        Schema::create('student_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30); // birth_certificate | previous_marksheet | nid_copy | other
            $table->string('title', 120);
            $table->string('path');
            $table->string('mime', 100);
            $table->unsignedInteger('size');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_documents');
        Schema::dropIfExists('students');
    }
};
