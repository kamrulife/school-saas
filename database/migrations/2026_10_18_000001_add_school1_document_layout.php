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
            $table->string('page_layout', 16)->default('landscape')->after('kind');
            $table->unsignedSmallInteger('layout_width')->nullable()->after('page_layout');
            $table->unsignedSmallInteger('layout_height')->nullable()->after('layout_width');
            $table->unsignedTinyInteger('photo_style')->default(1)->after('layout_height');
            $table->unsignedSmallInteger('photo_size')->default(100)->after('photo_style');
            $table->unsignedSmallInteger('top_space')->default(20)->after('photo_size');
            $table->unsignedSmallInteger('bottom_space')->default(20)->after('top_space');
            $table->unsignedSmallInteger('right_space')->default(20)->after('bottom_space');
            $table->unsignedSmallInteger('left_space')->default(20)->after('right_space');
            $table->string('logo')->nullable()->after('background');
            $table->string('signature')->nullable()->after('logo');
            $table->string('qr_field', 32)->default('register_no')->after('signature');
        });

        $admit = <<<'HTML'
<div style="text-align:center">{logo}</div>
<div style="text-align:center;font-family:Arial,sans-serif;font-size:22px;font-weight:bold">{institute_name}</div>
<div style="text-align:center;font-family:Arial,sans-serif;font-size:13px">{institute_address}</div>
<div style="text-align:center;margin:8px 0;font-family:Arial,sans-serif;font-size:20px"><b>ADMIT CARD</b></div>
<div style="text-align:center;font-family:Arial,sans-serif">{exam_name}</div>
<table style="width:100%;margin-top:12px;font-family:Arial,sans-serif;font-size:14px">
<tr>
<td style="width:110px;vertical-align:top">{student_photo}</td>
<td>
Name: <b>{name}</b><br>
Father: {father_name}<br>
Class: {class} {section} &nbsp; Roll: {roll}<br>
Reg. No: {register_no}<br>
Date of Birth: {birthday}
</td>
<td style="width:90px;vertical-align:top">{qr_code}</td>
</tr>
</table>
<div style="margin-top:12px">{subject_list_table}</div>
<div style="display:flex;justify-content:space-between;margin-top:24px;font-family:Arial,sans-serif;font-size:13px">
<span>Date: {print_date}</span>
<span style="text-align:center">{signature}<br>Controller of Examinations</span>
</div>
HTML;

        $idCard = <<<'HTML'
<div style="display:flex;align-items:center;gap:8px">{logo}<div><div style="font-family:Arial,sans-serif;font-size:14px;font-weight:bold">{institute_name}</div><div style="font-family:Arial,sans-serif;font-size:10px">{institute_address}</div></div></div>
<hr>
<div style="display:flex;gap:8px;margin-top:6px">
<div>{student_photo}</div>
<div style="font-family:Arial,sans-serif;font-size:12px;line-height:1.45">
Name: <b>{name}</b><br>
Class: {class} {section}<br>
Roll: {roll}<br>
ID: {register_no}
</div>
<div>{qr_code}</div>
</div>
<div style="text-align:right;margin-top:8px">{signature}</div>
HTML;

        DB::table('document_templates')->where('kind', 'admit_card')->update([
            'page_layout' => 'custom',
            'layout_width' => 210,
            'layout_height' => 148,
            'body' => $admit,
        ]);
        DB::table('document_templates')->where('kind', 'id_card')->update([
            'page_layout' => 'custom',
            'layout_width' => 86,
            'layout_height' => 54,
            'top_space' => 8,
            'bottom_space' => 8,
            'left_space' => 8,
            'right_space' => 8,
            'photo_size' => 70,
            'body' => $idCard,
        ]);
        DB::table('document_templates')->whereIn('kind', ['certificate', 'testimonial', 'transfer'])->update([
            'page_layout' => 'landscape',
            'layout_width' => 297,
            'layout_height' => 210,
        ]);
    }

    public function down(): void
    {
        Schema::table('document_templates', function (Blueprint $table) {
            $table->dropColumn([
                'page_layout', 'layout_width', 'layout_height', 'photo_style', 'photo_size',
                'top_space', 'bottom_space', 'right_space', 'left_space', 'logo', 'signature', 'qr_field',
            ]);
        });
    }
};
