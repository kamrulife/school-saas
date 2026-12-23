<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Content that belongs only to frontend design 2. Design 1 keeps its own tables. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('theme2_items', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 20);
            $table->foreignId('parent_id')->nullable()->constrained('theme2_items')->cascadeOnDelete();
            $table->string('title', 190)->nullable();
            $table->string('name', 120)->nullable();
            $table->string('designation', 160)->nullable();
            $table->string('url', 500)->nullable();
            $table->string('image')->nullable();
            $table->longText('body')->nullable();
            $table->string('group', 30)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('new_tab')->default(false);
            $table->boolean('show_on_home')->default(true);
            $table->timestamps();

            $table->index(['kind', 'position']);
            $table->index(['kind', 'group']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('theme2_items');
    }
};
