<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tenant tables that need school_id (operational + website + academic). */
    private array $tables = [
        'branches',
        'users',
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
        'online_exams',
        'online_exam_attempts',
        'class_tests',
        'donations',
        'academic_sessions',
        'school_classes',
        'shifts',
        'subjects',
        'academic_groups',
        'fee_heads',
        'grades',
        'holidays',
        'account_heads',
        'custom_roles',
        'document_templates',
        'class_fees',
        'seo_pages',
        'question_groups',
        'questions',
        'web_menus',
        'web_sliders',
        'web_messages',
        'web_pages',
        'web_events',
        'web_people',
        'web_albums',
        'web_photos',
        'web_videos',
        'web_links',
        'web_downloads',
        'web_board_results',
        'web_contact_messages',
        'theme2_items',
        'theme2_sliders',
        'theme2_messages',
        'theme2_menus',
        'theme2_links',
        'theme2_photos',
        'theme2_videos',
        'theme4_items',
        'theme4_sliders',
        'theme4_messages',
        'theme4_menus',
        'theme4_links',
        'theme4_photos',
        'theme4_videos',
        'chat_conversations',
        'backups',
    ];

    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2)->default(0);
            $table->string('billing_period', 20)->default('yearly'); // monthly|yearly|lifetime
            $table->unsignedInteger('max_students')->nullable();
            $table->unsignedInteger('max_branches')->nullable();
            $table->json('features')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('custom_domain')->nullable()->unique();
            $table->timestamp('domain_verified_at')->nullable();
            $table->string('domain_verify_token', 64)->nullable();
            $table->foreignId('package_id')->nullable()->constrained('packages')->nullOnDelete();
            $table->string('status', 20)->default('active'); // trial|active|suspended
            $table->foreignId('owner_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->string('status', 20)->default('active'); // active|expired|cancelled
            $table->string('gateway', 40)->nullable();
            $table->string('gateway_ref')->nullable();
            $table->timestamps();
        });

        Schema::create('package_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
            $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
            $table->string('school_name');
            $table->string('school_slug')->nullable();
            $table->string('buyer_name');
            $table->string('buyer_email');
            $table->string('buyer_phone', 40)->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('payment_method', 20); // sslcommerz|manual
            $table->string('status', 20)->default('pending'); // pending|paid|approved|rejected|failed
            $table->string('gateway_ref')->nullable()->index();
            $table->text('admin_note')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        $now = now();
        $basicId = DB::table('packages')->insertGetId([
            'name' => 'Basic',
            'slug' => 'basic',
            'description' => 'Core school management for small campuses.',
            'price' => 4999,
            'billing_period' => 'yearly',
            'max_students' => 500,
            'max_branches' => 1,
            'features' => json_encode(['website', 'students', 'fees', 'exams']),
            'is_active' => true,
            'sort_order' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('packages')->insert([
            [
                'name' => 'Standard',
                'slug' => 'standard',
                'description' => 'Multi-branch schools with portal & SMS.',
                'price' => 9999,
                'billing_period' => 'yearly',
                'max_students' => 2000,
                'max_branches' => 5,
                'features' => json_encode(['website', 'students', 'fees', 'exams', 'portal', 'sms', 'custom_domain']),
                'is_active' => true,
                'sort_order' => 2,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Premium',
                'slug' => 'premium',
                'description' => 'Unlimited scale with all modules.',
                'price' => 19999,
                'billing_period' => 'yearly',
                'max_students' => null,
                'max_branches' => null,
                'features' => json_encode(['website', 'students', 'fees', 'exams', 'portal', 'sms', 'custom_domain', 'inventory', 'live_class']),
                'is_active' => true,
                'sort_order' => 3,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $schoolId = DB::table('schools')->insertGetId([
            'name' => DB::table('settings')->where('key', 'school_name_en')->value('value')
                ?: DB::table('settings')->where('key', 'school_name_bn')->value('value')
                ?: 'Main School',
            'slug' => 'school1',
            'custom_domain' => null,
            'domain_verified_at' => null,
            'domain_verify_token' => null,
            'package_id' => $basicId,
            'status' => 'active',
            'owner_user_id' => DB::table('users')->where('role', 'admin')->orderBy('id')->value('id'),
            'meta' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('subscriptions')->insert([
            'school_id' => $schoolId,
            'package_id' => $basicId,
            'starts_at' => $now,
            'ends_at' => $now->copy()->addYear(),
            'status' => 'active',
            'gateway' => 'manual',
            'gateway_ref' => 'seed-default',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ($this->tables as $table) {
            if (! Schema::hasTable($table) || Schema::hasColumn($table, 'school_id')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->unsignedBigInteger('school_id')->nullable()->after('id')->index();
            });

            DB::table($table)->whereNull('school_id')->update(['school_id' => $schoolId]);
        }

        // Settings: school-scoped keys (drop global unique on key)
        if (Schema::hasTable('settings') && ! Schema::hasColumn('settings', 'school_id')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->unsignedBigInteger('school_id')->nullable()->after('id')->index();
            });

            DB::table('settings')->whereNull('school_id')->update(['school_id' => $schoolId]);

            Schema::table('settings', function (Blueprint $table) {
                $table->dropUnique(['key']);
                $table->unique(['school_id', 'key']);
            });
        }

        // Branch codes unique per school (best-effort; skip if index names differ)
        if (Schema::hasTable('branches') && Schema::hasColumn('branches', 'code')) {
            try {
                Schema::table('branches', function (Blueprint $table) {
                    $table->dropUnique(['code']);
                });
                Schema::table('branches', function (Blueprint $table) {
                    $table->unique(['school_id', 'code']);
                });
            } catch (\Throwable) {
                // keep going — school_id column is what matters for tenancy
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('settings') && Schema::hasColumn('settings', 'school_id')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->dropUnique(['school_id', 'key']);
            });
            Schema::table('settings', function (Blueprint $table) {
                $table->dropColumn('school_id');
                $table->unique('key');
            });
        }

        foreach (array_reverse($this->tables) as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'school_id')) {
                continue;
            }
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropColumn('school_id');
            });
        }

        Schema::dropIfExists('package_orders');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('schools');
        Schema::dropIfExists('packages');
    }
};
