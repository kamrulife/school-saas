<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->boolean('is_demo')->default(false)->after('status')->index();
            $table->timestamp('demo_selected_at')->nullable()->after('is_demo')->index();
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropIndex(['is_demo']);
            $table->dropIndex(['demo_selected_at']);
            $table->dropColumn(['is_demo', 'demo_selected_at']);
        });
    }
};
