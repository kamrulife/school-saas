<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('teacher_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'subject_id', 'school_class_id']);
        });

        Schema::create('exam_routines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->date('exam_date');
            $table->time('starts_at')->nullable();
            $table->time('ends_at')->nullable();
            $table->string('room', 40)->nullable();
            $table->timestamps();
        });

        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->string('title', 160);
            $table->date('date');
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('student_leaves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->date('from_date');
            $table->date('to_date');
            $table->string('reason', 255);
            $table->string('status', 20)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('diaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
            $table->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete();
            $table->date('entry_date');
            $table->string('title', 160);
            $table->text('body')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('account_heads', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10); // income | expense
            $table->string('name', 80);
            $table->timestamps();
            $table->unique(['type', 'name']);
        });

        Schema::create('custom_roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('slug', 40)->unique();
            $table->json('permissions')->nullable();
            $table->timestamps();
        });

        Schema::create('backups', function (Blueprint $table) {
            $table->id();
            $table->string('filename');
            $table->unsignedBigInteger('size')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('students', function (Blueprint $table) {
            $table->foreignId('group_id')->nullable()->after('shift_id')->constrained('academic_groups')->nullOnDelete();
        });

        Schema::table('admission_applications', function (Blueprint $table) {
            $table->string('list_status', 20)->nullable()->after('status'); // selected | waiting
            $table->string('exam_roll', 30)->nullable()->after('list_status');
            $table->decimal('fee_amount', 12, 2)->default(0)->after('exam_roll');
            $table->decimal('fee_paid', 12, 2)->default(0)->after('fee_amount');
            $table->string('fee_method', 20)->nullable()->after('fee_paid');
            $table->date('fee_paid_on')->nullable()->after('fee_method');
            $table->timestamp('cancelled_at')->nullable()->after('fee_paid_on');
            $table->foreignId('temp_user_id')->nullable()->after('cancelled_at')->constrained('users')->nullOnDelete();
            $table->foreignId('group_id')->nullable()->after('school_class_id')->constrained('academic_groups')->nullOnDelete();
        });

        Schema::table('exam_marks', function (Blueprint $table) {
            $table->decimal('cq', 6, 2)->nullable()->after('marks');
            $table->decimal('mcq', 6, 2)->nullable()->after('cq');
            $table->decimal('practical', 6, 2)->nullable()->after('mcq');
        });

        Schema::table('exams', function (Blueprint $table) {
            $table->boolean('is_model_test')->default(false)->after('is_published');
            $table->boolean('is_public')->default(false)->after('is_model_test');
            $table->timestamp('published_at')->nullable()->after('is_public');
        });

        Schema::table('notices', function (Blueprint $table) {
            $table->foreignId('school_class_id')->nullable()->after('audience')->constrained('school_classes')->nullOnDelete();
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('account_head_id')->nullable()->after('category')->constrained('account_heads')->nullOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('custom_role_id')->nullable()->after('role')->constrained('custom_roles')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('custom_role_id');
        });
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('account_head_id');
        });
        Schema::table('notices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('school_class_id');
        });
        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn(['is_model_test', 'is_public', 'published_at']);
        });
        Schema::table('exam_marks', function (Blueprint $table) {
            $table->dropColumn(['cq', 'mcq', 'practical']);
        });
        Schema::table('admission_applications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('temp_user_id');
            $table->dropConstrainedForeignId('group_id');
            $table->dropColumn(['list_status', 'exam_roll', 'fee_amount', 'fee_paid', 'fee_method', 'fee_paid_on', 'cancelled_at']);
        });
        Schema::table('students', function (Blueprint $table) {
            $table->dropConstrainedForeignId('group_id');
        });
        Schema::dropIfExists('backups');
        Schema::dropIfExists('custom_roles');
        Schema::dropIfExists('account_heads');
        Schema::dropIfExists('diaries');
        Schema::dropIfExists('student_leaves');
        Schema::dropIfExists('holidays');
        Schema::dropIfExists('exam_routines');
        Schema::dropIfExists('teacher_subjects');
        Schema::dropIfExists('academic_groups');
    }
};
