<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Scrolling news on Design 2 is longer than a menu title. */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE theme2_items MODIFY title VARCHAR(1000) NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE theme2_items MODIFY title VARCHAR(190) NULL');
    }
};
