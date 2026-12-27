<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $defaultBranchId = DB::table('branches')->where('is_default', true)->value('id')
            ?? DB::table('branches')->orderBy('id')->value('id');

        $defaultSchoolId = DB::table('schools')->orderBy('id')->value('id');

        $tables = [
            'academic_sessions',
            'school_classes',
            'sections',
            'shifts',
            'subjects',
            'academic_groups',
        ];

        foreach ($tables as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            if (! Schema::hasColumn($table, 'school_id')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->foreignId('school_id')->nullable()->after('id')->constrained('schools')->cascadeOnDelete();
                });
            }

            if ($defaultSchoolId !== null) {
                DB::table($table)->whereNull('school_id')->update(['school_id' => $defaultSchoolId]);
            }

            if (! Schema::hasColumn($table, 'branch_id')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->foreignId('branch_id')->nullable()->after('school_id')->constrained('branches')->nullOnDelete();
                });
            }

            if ($defaultBranchId !== null) {
                DB::table($table)->whereNull('branch_id')->update(['branch_id' => $defaultBranchId]);
            }
        }

        // Drop old global unique indexes and add tenant + branch scoped composite unique indexes.
        $this->dropIndexIfExists('academic_sessions', 'academic_sessions_name_unique');
        $this->addUniqueIfMissing('academic_sessions', ['school_id', 'branch_id', 'name'], 'academic_sessions_school_branch_name_unique');

        $this->dropIndexIfExists('school_classes', 'school_classes_name_unique');
        $this->addUniqueIfMissing('school_classes', ['school_id', 'branch_id', 'name'], 'school_classes_school_branch_name_unique');

        $this->addIndexIfMissing('sections', ['school_class_id'], 'sections_school_class_id_idx');
        $this->dropIndexIfExists('sections', 'sections_school_class_id_name_unique');
        $this->addUniqueIfMissing('sections', ['school_id', 'branch_id', 'school_class_id', 'name'], 'sections_school_branch_class_name_unique');

        $this->dropIndexIfExists('shifts', 'shifts_name_unique');
        $this->addUniqueIfMissing('shifts', ['school_id', 'branch_id', 'name'], 'shifts_school_branch_name_unique');

        $this->dropIndexIfExists('subjects', 'subjects_name_school_class_id_unique');
        $this->addUniqueIfMissing('subjects', ['school_id', 'branch_id', 'school_class_id', 'name'], 'subjects_school_branch_class_name_unique');

        $this->dropIndexIfExists('academic_groups', 'academic_groups_name_unique');
        $this->addUniqueIfMissing('academic_groups', ['school_id', 'branch_id', 'name'], 'academic_groups_school_branch_name_unique');
    }

    public function down(): void
    {
        $this->dropIndexIfExists('academic_sessions', 'academic_sessions_school_branch_name_unique');
        $this->addUniqueIfMissing('academic_sessions', ['name'], 'academic_sessions_name_unique');

        $this->dropIndexIfExists('school_classes', 'school_classes_school_branch_name_unique');
        $this->addUniqueIfMissing('school_classes', ['name'], 'school_classes_name_unique');

        $this->dropIndexIfExists('sections', 'sections_school_branch_class_name_unique');
        $this->addUniqueIfMissing('sections', ['school_class_id', 'name'], 'sections_school_class_id_name_unique');

        $this->dropIndexIfExists('shifts', 'shifts_school_branch_name_unique');
        $this->addUniqueIfMissing('shifts', ['name'], 'shifts_name_unique');

        $this->dropIndexIfExists('subjects', 'subjects_school_branch_class_name_unique');
        $this->addUniqueIfMissing('subjects', ['name', 'school_class_id'], 'subjects_name_school_class_id_unique');

        $this->dropIndexIfExists('academic_groups', 'academic_groups_school_branch_name_unique');
    }

    private function dropIndexIfExists(string $table, string $indexName): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $indexes = Schema::getIndexes($table);
        foreach ($indexes as $index) {
            if (($index['name'] ?? null) === $indexName) {
                Schema::table($table, function (Blueprint $blueprint) use ($indexName) {
                    $blueprint->dropUnique($indexName);
                });
                return;
            }
        }
    }

    private function addUniqueIfMissing(string $table, array $columns, string $indexName): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $indexes = Schema::getIndexes($table);
        foreach ($indexes as $index) {
            if (($index['name'] ?? null) === $indexName) {
                return;
            }
        }

        Schema::table($table, function (Blueprint $blueprint) use ($columns, $indexName) {
            $blueprint->unique($columns, $indexName);
        });
    }

    private function addIndexIfMissing(string $table, array $columns, string $indexName): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $indexes = Schema::getIndexes($table);
        foreach ($indexes as $index) {
            if (($index['name'] ?? null) === $indexName) {
                return;
            }
        }

        Schema::table($table, function (Blueprint $blueprint) use ($columns, $indexName) {
            $blueprint->index($columns, $indexName);
        });
    }
};
