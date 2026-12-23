<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_templates', function (Blueprint $table) {
            $table->string('background')->nullable()->after('accent');
            $table->string('school_address', 200)->nullable()->after('background');
            $table->string('sign_left', 80)->nullable()->after('footer');
            $table->string('wish_text', 200)->nullable()->after('sign_left');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->string('village', 80)->nullable()->after('present_address');
            $table->string('post_office', 80)->nullable()->after('village');
            $table->string('upazila', 80)->nullable()->after('post_office');
            $table->string('district', 80)->nullable()->after('upazila');
        });

        DB::table('document_templates')->where('kind', 'testimonial')->update([
            'body' => 'He/She has been a regular student of this institution in the year {year}, in the class {class}, and has passed with a GPA of {gpa}. He/She is eligible for promotion to the next class. This certificate is issued upon the request of the guardian.',
            'sign_left' => 'Controller of examinations',
            'wish_text' => 'I wish him/her all the success in life.',
            'footer' => 'Principal',
        ]);
        DB::table('document_templates')->where('kind', 'certificate')->update([
            'sign_left' => 'Controller of examinations',
            'wish_text' => 'I wish him/her all the success in life.',
            'footer' => 'Principal',
        ]);
        DB::table('document_templates')->where('kind', 'transfer')->update([
            'sign_left' => 'Controller of examinations',
            'wish_text' => 'I wish him/her all the success in life.',
            'footer' => 'Principal',
        ]);
    }

    public function down(): void
    {
        Schema::table('document_templates', function (Blueprint $table) {
            $table->dropColumn(['background', 'school_address', 'sign_left', 'wish_text']);
        });
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['village', 'post_office', 'upazila', 'district']);
        });
    }
};
