<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('academic_sessions')) {
            return;
        }

        $indexes = Schema::getIndexes('academic_sessions');
        $hasOldUnique = collect($indexes)->contains(fn (array $index) => ($index['name'] ?? null) === 'academic_sessions_school_id_name_unique');
        $hasCompositeUnique = collect($indexes)->contains(fn (array $index) => ($index['name'] ?? null) === 'academic_sessions_school_branch_name_unique');

        if ($hasOldUnique) {
            Schema::table('academic_sessions', function (Blueprint $table) {
                $table->dropUnique('academic_sessions_school_id_name_unique');
            });
        }

        if (! $hasCompositeUnique) {
            Schema::table('academic_sessions', function (Blueprint $table) {
                $table->unique(['school_id', 'branch_id', 'name'], 'academic_sessions_school_branch_name_unique');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('academic_sessions')) {
            return;
        }

        $indexes = Schema::getIndexes('academic_sessions');
        $hasOldUnique = collect($indexes)->contains(fn (array $index) => ($index['name'] ?? null) === 'academic_sessions_school_id_name_unique');

        if (! $hasOldUnique) {
            Schema::table('academic_sessions', function (Blueprint $table) {
                $table->unique(['school_id', 'name'], 'academic_sessions_school_id_name_unique');
            });
        }
    }
};
