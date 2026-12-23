<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Operational tables that belong to a school campus/branch. */
    private array $tables = [
        'students',
        'employees',
        'admission_applications',
        'attendances',
        'device_attendances',
        'staff_attendances',
        'invoices',
        'payments',
        'transactions',
        'exams',
        'exam_marks',
        'exam_routines',
        'books',
        'book_issues',
        'inventory_warehouses',
        'inventory_items',
        'inventory_stocks',
        'inventory_purchases',
        'inventory_distributions',
        'inventory_expenses',
        'inventory_funds',
        'inventory_suppliers',
        'hostels',
        'hostel_allocations',
        'transport_routes',
        'transport_assignments',
        'visitors',
        'sms_logs',
        'leave_requests',
        'student_leaves',
        'payrolls',
        'homework',
        'diaries',
        'routines',
        'live_classes',
        'teacher_subjects',
        'question_papers',
        'notices',
        'sections',
        'messages',
        'online_payments',
        'student_promotions',
        'notification_notes',
        'setup_entries',
    ];

    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 32)->unique();
            $table->string('address')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $defaultId = DB::table('branches')->insertGetId([
            'name' => 'Main Campus',
            'code' => 'MAIN',
            'address' => null,
            'phone' => null,
            'email' => null,
            'is_active' => true,
            'is_default' => true,
            'sort_order' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->after('custom_role_id')->constrained('branches')->nullOnDelete();
        });

        foreach ($this->tables as $table) {
            if (! Schema::hasTable($table) || Schema::hasColumn($table, 'branch_id')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            });

            DB::table($table)->whereNull('branch_id')->update(['branch_id' => $defaultId]);
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->tables) as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'branch_id')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($table) {
                $blueprint->dropConstrainedForeignId('branch_id');
            });
        }

        if (Schema::hasColumn('users', 'branch_id')) {
            Schema::table('users', function (Blueprint $blueprint) {
                $blueprint->dropConstrainedForeignId('branch_id');
            });
        }

        Schema::dropIfExists('branches');
    }
};
