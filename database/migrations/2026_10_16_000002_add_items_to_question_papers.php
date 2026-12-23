<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('question_papers', function (Blueprint $table) {
            $table->foreignId('school_class_id')->nullable()->after('subject_id')->constrained('school_classes')->nullOnDelete();
            $table->unsignedSmallInteger('duration_minutes')->nullable()->after('full_marks');
            $table->json('items')->nullable()->after('body');
        });
    }

    public function down(): void
    {
        Schema::table('question_papers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('school_class_id');
            $table->dropColumn(['duration_minutes', 'items']);
        });
    }
};
