<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('custom_roles', function (Blueprint $table) {
            $table->dropUnique('custom_roles_slug_unique');
            $table->unique(['school_id', 'slug'], 'custom_roles_school_slug_unique');
        });
    }

    public function down(): void
    {
        Schema::table('custom_roles', function (Blueprint $table) {
            $table->dropUnique('custom_roles_school_slug_unique');
            $table->unique('slug', 'custom_roles_slug_unique');
        });
    }
};
