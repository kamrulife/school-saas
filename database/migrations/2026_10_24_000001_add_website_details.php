<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Course price, person address, video albums and messages sent from the website contact form. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('web_pages', function (Blueprint $table) {
            $table->string('price', 60)->nullable()->after('image');
        });

        Schema::table('web_people', function (Blueprint $table) {
            $table->string('address', 255)->nullable()->after('email');
        });

        Schema::table('web_videos', function (Blueprint $table) {
            $table->string('album', 190)->nullable()->after('title');
        });

        Schema::create('web_contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 160);
            $table->text('message');
            $table->string('ip', 45)->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('web_contact_messages');

        Schema::table('web_videos', fn (Blueprint $table) => $table->dropColumn('album'));
        Schema::table('web_people', fn (Blueprint $table) => $table->dropColumn('address'));
        Schema::table('web_pages', fn (Blueprint $table) => $table->dropColumn('price'));
    }
};
