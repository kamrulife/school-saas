<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            if (! Schema::hasColumn('schools', 'is_demo')) {
                $table->boolean('is_demo')->default(false)->after('status')->index();
            }

            if (! Schema::hasColumn('schools', 'demo_selected_at')) {
                $table->timestamp('demo_selected_at')->nullable()->after('is_demo')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            if (Schema::hasColumn('schools', 'demo_selected_at')) {
                $table->dropColumn('demo_selected_at');
            }

            if (Schema::hasColumn('schools', 'is_demo')) {
                $table->dropColumn('is_demo');
            }
        });
    }
};
