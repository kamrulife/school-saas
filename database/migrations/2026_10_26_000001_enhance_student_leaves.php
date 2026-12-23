<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_leaves', function (Blueprint $table) {
            $table->string('type', 30)->default('casual')->after('student_id');
            $table->text('details')->nullable()->after('reason');
            $table->string('attachment')->nullable()->after('details');
            $table->string('admin_note', 500)->nullable()->after('reviewed_by');
        });
    }

    public function down(): void
    {
        Schema::table('student_leaves', function (Blueprint $table) {
            $table->dropColumn(['type', 'details', 'attachment', 'admin_note']);
        });
    }
};
