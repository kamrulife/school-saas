<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('staff_attendances', 'source')) {
            Schema::table('staff_attendances', function (Blueprint $table) {
                $table->string('source', 20)->default('manual')->index()->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('staff_attendances', 'source')) {
            Schema::table('staff_attendances', function (Blueprint $table) {
                $table->dropIndex(['source']);
                $table->dropColumn('source');
            });
        }
    }
};
