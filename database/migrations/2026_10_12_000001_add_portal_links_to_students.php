<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Student / parent portal logins. A parent may have several children, so the parent link lives on the student.
        Schema::table('students', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('student_uid')->constrained('users')->nullOnDelete();
            $table->foreignId('parent_user_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_user_id');
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
