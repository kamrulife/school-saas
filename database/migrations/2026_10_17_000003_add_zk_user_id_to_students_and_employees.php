<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('zk_user_id', 40)->nullable()->after('student_uid');
            $table->unique('zk_user_id');
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->string('zk_user_id', 40)->nullable()->after('user_id');
            $table->unique('zk_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique(['zk_user_id']);
            $table->dropColumn('zk_user_id');
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->dropUnique(['zk_user_id']);
            $table->dropColumn('zk_user_id');
        });
    }
};
