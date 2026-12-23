<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('web_menus', function (Blueprint $table) {
            $table->boolean('hide_on_top')->default(false)->after('new_tab');
        });
    }

    public function down(): void
    {
        Schema::table('web_menus', function (Blueprint $table) {
            $table->dropColumn('hide_on_top');
        });
    }
};
