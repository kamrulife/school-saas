<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Public school website: menu, slider, messages, pages, events, people lists, gallery, links, downloads. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('web_menus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('web_menus')->cascadeOnDelete();
            $table->string('title', 120);
            $table->string('url', 500)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('new_tab')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('web_sliders', function (Blueprint $table) {
            $table->id();
            $table->string('image');
            $table->string('caption', 200)->nullable();
            $table->string('url', 500)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('web_messages', function (Blueprint $table) {
            $table->id();
            $table->string('heading', 160);
            $table->string('name', 120);
            $table->string('designation', 120)->nullable();
            $table->string('slug', 190)->unique();
            $table->string('photo')->nullable();
            $table->longText('body');
            $table->unsignedInteger('position')->default(0);
            $table->boolean('show_on_home')->default(true);
            $table->timestamps();
        });

        Schema::create('web_pages', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->default('page'); // page | course
            $table->string('title', 190);
            $table->string('slug', 190)->unique();
            $table->string('image')->nullable();
            $table->longText('body')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('web_events', function (Blueprint $table) {
            $table->id();
            $table->string('title', 190);
            $table->string('slug', 190)->unique();
            $table->date('event_date');
            $table->string('image')->nullable();
            $table->longText('body')->nullable();
            $table->timestamps();

            $table->index('event_date');
        });

        Schema::create('web_people', function (Blueprint $table) {
            $table->id();
            // governing | management | former_headmaster | former_president | donor | harassment | cabinet | scholar
            $table->string('group', 30);
            $table->string('name', 160);
            $table->string('category', 120)->nullable();
            $table->string('designation', 160)->nullable();
            $table->string('photo')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email', 160)->nullable();
            $table->string('class_name', 60)->nullable();
            $table->string('roll', 30)->nullable();
            $table->string('period', 80)->nullable();
            $table->text('note')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['group', 'position']);
        });

        Schema::create('web_albums', function (Blueprint $table) {
            $table->id();
            $table->string('title', 190);
            $table->string('slug', 190)->unique();
            $table->string('cover')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('web_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('web_album_id')->constrained('web_albums')->cascadeOnDelete();
            $table->string('image');
            $table->string('caption', 200)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('web_videos', function (Blueprint $table) {
            $table->id();
            $table->string('title', 190);
            $table->string('url', 500);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('web_links', function (Blueprint $table) {
            $table->id();
            // ticker | important | students_corner | services | logins | more_links | universities | social
            $table->string('group', 30);
            $table->string('title', 190);
            $table->string('url', 500)->nullable();
            $table->string('image')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['group', 'position']);
        });

        Schema::create('web_downloads', function (Blueprint $table) {
            $table->id();
            $table->string('title', 190);
            $table->string('category', 120)->nullable();
            $table->string('file');
            $table->date('published_on');
            $table->timestamps();
        });

        Schema::create('web_board_results', function (Blueprint $table) {
            $table->id();
            $table->string('exam', 40); // SSC, JSC, SSC Vocational...
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('examinees')->default(0);
            $table->unsignedInteger('passed')->default(0);
            $table->unsignedInteger('a_plus')->default(0);
            $table->unsignedInteger('a')->default(0);
            $table->unsignedInteger('a_minus')->default(0);
            $table->unsignedInteger('b')->default(0);
            $table->unsignedInteger('c')->default(0);
            $table->unsignedInteger('d')->default(0);
            $table->unsignedInteger('f')->default(0);
            $table->timestamps();
        });

        Schema::table('notices', function (Blueprint $table) {
            $table->string('category', 120)->nullable()->after('title');
            $table->string('attachment')->nullable()->after('body');
            $table->boolean('is_public')->default(true)->after('is_pinned');
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->string('photo')->nullable()->after('name');
            $table->string('web_group', 20)->default('teacher')->after('status'); // teacher | staff | hidden
            $table->unsignedInteger('web_position')->default(0)->after('web_group');
            $table->string('qualification', 255)->nullable()->after('web_position');
            $table->text('bio')->nullable()->after('qualification');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['photo', 'web_group', 'web_position', 'qualification', 'bio']);
        });

        Schema::table('notices', function (Blueprint $table) {
            $table->dropColumn(['category', 'attachment', 'is_public']);
        });

        foreach (['web_board_results', 'web_downloads', 'web_links', 'web_videos', 'web_photos', 'web_albums', 'web_people', 'web_events', 'web_pages', 'web_messages', 'web_sliders', 'web_menus'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
