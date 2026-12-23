<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Design 2 keeps its own search titles. Design 1 rows stay on theme 1. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seo_pages', function (Blueprint $table) {
            $table->dropUnique(['path']);
        });

        Schema::table('seo_pages', function (Blueprint $table) {
            $table->string('theme', 1)->default('1')->after('id');
            $table->unique(['theme', 'path']);
        });
    }

    public function down(): void
    {
        Schema::table('seo_pages', function (Blueprint $table) {
            $table->dropUnique(['theme', 'path']);
            $table->dropColumn('theme');
            $table->unique('path');
        });
    }
};
