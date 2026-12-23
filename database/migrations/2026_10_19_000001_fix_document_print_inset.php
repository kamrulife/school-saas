<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $html = <<<'HTML'
<div style="text-align:center;font-family:Arial,Helvetica,sans-serif;font-size:14px">{print_date}</div>
<div style="text-align:center;margin-top:6px"><b><span style="font-size:26px;font-family:'Times New Roman',Times,serif">{institute_name}</span></b></div>
<div style="text-align:center;font-family:Arial,Helvetica,sans-serif;font-size:13px">{institute_email} | {institute_mobile_no}</div>
<div style="text-align:center;font-family:Arial,Helvetica,sans-serif;font-size:13px">{institute_address}</div>
<table style="width:100%;border:none;border-collapse:collapse;margin:10px 0 6px">
<tr>
<td style="width:32%;text-align:left;vertical-align:middle;font-family:Arial,Helvetica,sans-serif;font-size:13px"><b>Registration No</b>: {register_no}</td>
<td style="width:36%;text-align:center;vertical-align:middle">{student_photo}</td>
<td style="width:32%;text-align:right;vertical-align:middle;font-family:Arial,Helvetica,sans-serif;font-size:13px"><b>Admission On</b>: {admission_date}</td>
</tr>
</table>
<div style="text-align:center;margin:6px 0 10px"><span style="font-size:22px;font-family:'Times New Roman',Times,serif"><b>{title}</b></span></div>
<div class="script-line">This Is To Certify That <b>{name}</b>, son/daughter of <b>{father_name}</b> &amp; <b>{mother_name}</b>, of <b>{institute_name}</b>, bearing Roll <b>{roll}</b>, class <b>{class}</b>, has been a regular student in the year <b>{year}</b>. Date of birth as recorded is <b>{birthday}</b>. Obtained GPA <b>{result_status}</b> in the scale of 5.00.</div>
<div style="display:flex;justify-content:space-between;gap:16px;margin-top:18px;font-family:Arial,Helvetica,sans-serif;font-size:13px"><span>Date of Publication of Result: {print_date}</span><span>{signature}<br>Principal signature</span></div>
HTML;

        DB::table('document_templates')->whereIn('kind', ['testimonial', 'certificate', 'transfer'])->update([
            'top_space' => 80,
            'bottom_space' => 72,
            'left_space' => 80,
            'right_space' => 80,
            'photo_size' => 70,
        ]);
        DB::table('document_templates')->whereIn('kind', ['testimonial', 'certificate'])->update([
            'body' => $html,
        ]);
    }

    public function down(): void
    {
        //
    }
};
