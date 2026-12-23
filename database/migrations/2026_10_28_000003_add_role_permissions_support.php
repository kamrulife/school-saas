<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('custom_roles', function (Blueprint $table) {
            if (! Schema::hasColumn('custom_roles', 'is_system')) {
                $table->boolean('is_system')->default(false)->after('slug');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'custom_role_id')) {
                $table->foreignId('custom_role_id')->nullable()->after('role')->constrained('custom_roles')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'custom_role_id')) {
                $table->dropConstrainedForeignId('custom_role_id');
            }
        });

        Schema::table('custom_roles', function (Blueprint $table) {
            if (Schema::hasColumn('custom_roles', 'is_system')) {
                $table->dropColumn('is_system');
            }
        });
    }
};
