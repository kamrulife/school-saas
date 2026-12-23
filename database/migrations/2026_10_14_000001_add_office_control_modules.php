<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('question_papers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 160);
            $table->text('body')->nullable();
            $table->unsignedSmallInteger('full_marks')->default(100);
            $table->boolean('is_published')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('visitors', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('phone', 20)->nullable();
            $table->string('purpose', 160);
            $table->string('to_meet', 120)->nullable();
            $table->date('visited_on');
            $table->time('in_time')->nullable();
            $table->time('out_time')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('setup_entries', function (Blueprint $table) {
            $table->id();
            $table->string('group_name', 60);
            $table->string('name', 80);
            $table->string('value', 160)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('notification_notes', function (Blueprint $table) {
            $table->id();
            $table->string('title', 160);
            $table->text('body');
            $table->string('audience', 20)->default('staff');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('students', function (Blueprint $table) {
            $table->date('card_expires_on')->nullable()->after('admitted_on');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('card_expires_on');
        });
        Schema::dropIfExists('notification_notes');
        Schema::dropIfExists('setup_entries');
        Schema::dropIfExists('visitors');
        Schema::dropIfExists('question_papers');
    }
};
