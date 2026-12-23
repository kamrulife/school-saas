<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Theme 1 scrolling news is a paragraph, not a 190-character title. */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE web_links MODIFY title TEXT NOT NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE web_links MODIFY title VARCHAR(190) NOT NULL');
    }
};
