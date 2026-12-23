<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $html = <<<'HTML'
<div style="text-align:center;font-family:Arial,sans-serif;font-size:14px">{print_date}</div>
<div style="text-align:center"><b><span style="font-size:28px;font-family:'Times New Roman',serif">{institute_name}</span></b></div>
<div style="text-align:center;font-family:Arial,sans-serif;font-size:13px">{institute_email} | {mobileno}</div>
<div style="text-align:center;font-family:Arial,sans-serif;font-size:13px">{institute_address}</div>
<div style="text-align:center;margin:14px 0"><b>Registration No</b>: {register_no} &nbsp;&nbsp;&nbsp; {student_photo} &nbsp;&nbsp;&nbsp; <b>Admission On</b>: {admission_date}</div>
<div style="text-align:center;margin:8px 0 14px"><span style="font-size:24px;font-family:'Times New Roman',serif"><b>{title}</b></span></div>
<div style="text-align:center;line-height:1.35;font-family:'Pinyon Script','Piano Script',cursive;font-size:28px">This Is To Certify That <b>{name}</b>, son/daughter of <b>{father_name}</b> &amp; <b>{mother_name}</b>, of <b>{institute_name}</b>, bearing Roll <b>{roll}</b>, class <b>{class}</b>, has been a regular student in the year <b>{year}</b>. Date of birth as recorded is <b>{birthday}</b>. Obtained GPA <b>{result_status}</b> in the scale of 5.00.</div>
<div style="display:flex;justify-content:space-between;margin-top:32px;font-family:Arial,sans-serif;font-size:13px"><span>Date of Publication of Result: {print_date}</span><span>Principal signature</span></div>
HTML;

        DB::table('document_templates')->where('kind', 'testimonial')->update(['body' => $html]);
        DB::table('document_templates')->where('kind', 'certificate')->update(['body' => $html]);
    }

    public function down(): void
    {
        //
    }
};
