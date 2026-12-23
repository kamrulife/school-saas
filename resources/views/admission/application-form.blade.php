@php
    $bangla = fn ($value) => is_string($value) && preg_match('/\p{Bengali}/u', $value);
    $fatherBn = $bangla($application->father_name) ? $application->father_name : '';
    $fatherEn = $fatherBn === '' ? $application->father_name : '';
    $motherBn = $bangla($application->mother_name) ? $application->mother_name : '';
    $motherEn = $motherBn === '' ? ($application->mother_name ?: '') : '';
    $age = $application->date_of_birth?->age;
@endphp
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <title>ভর্তি আবেদন ফরম - {{ $application->ref_no }}</title>
    <style>
        @if($pdf)
        @font-face {
            font-family: "Noto Bengali";
            src: url("file:///{{ str_replace('\\', '/', resource_path('fonts/NotoSansBengali-Regular.ttf')) }}") format("truetype");
        }
        @endif
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body { background: #d7e2f0; color: #1a1a1a; font-family: "Noto Bengali", "Nirmala UI", Arial, sans-serif; font-size: 11px; }
        .actions { width: 210mm; margin: 8px auto 0; text-align: right; }
        .actions button { padding: 8px 16px; border: 0; border-radius: 4px; background: #0c2f6b; color: #fff; cursor: pointer; }
        .page { width: 210mm; height: 297mm; margin: 8px auto 16px; background: #fff; border: 2.5mm solid #0c2f6b; padding: 0; overflow: hidden; position: relative; }
        .watermark { position: absolute; left: 50%; top: 42%; width: 70mm; margin-left: -35mm; opacity: 0.08; }
        .top { width: 100%; border-collapse: collapse; background: #0c2f6b; color: #fff; }
        .top td { vertical-align: middle; padding: 3mm 3mm 2mm; }
        .logo { width: 22mm; }
        .logo img { width: 18mm; height: 18mm; object-fit: contain; background: #fff; border-radius: 50%; }
        .title { text-align: center; }
        .bn { color: #ffe14a; font-size: 20px; font-weight: 700; line-height: 1.1; }
        .en { color: #fff; font-size: 13px; font-weight: 700; }
        .sub { color: #d6e4ff; font-size: 9px; line-height: 1.3; }
        .photo { width: 24mm; text-align: right; }
        .box { width: 18mm; height: 22mm; margin-left: auto; border: 1px solid #9bb4d6; background: #fff; color: #0c2f6b; text-align: center; overflow: hidden; position: relative; }
        .box img { width: 18mm; height: 18mm; object-fit: cover; display: block; }
        .cap { position: absolute; left: 0; right: 0; bottom: 0; background: #fff; font-size: 9px; line-height: 3.5mm; color: #0c2f6b; }
        .family-photos { width: 100%; border-collapse: collapse; margin: 2mm 0 1mm; }
        .family-photos td { width: 33.33%; text-align: center; vertical-align: top; padding: 1mm 2mm; }
        .family-box { width: 22mm; height: 26mm; margin: 0 auto; border: 1px solid #9bb4d6; background: #fff; overflow: hidden; position: relative; }
        .family-box img { width: 22mm; height: 22mm; object-fit: cover; display: block; }
        .family-box .cap { font-size: 8.5px; }
        .family-label { margin-top: 1mm; font-size: 9px; font-weight: 700; color: #0c2f6b; }
        .badge { width: 58mm; margin: 1.5mm auto 0; background: #f0c400; color: #111; text-align: center; font-weight: 700; font-size: 13px; line-height: 6.5mm; border-radius: 3mm; }
        .meta { width: 100%; border-collapse: collapse; margin: 1mm 0 0; }
        .meta td { padding: 0 3mm; }
        .meta .r { text-align: right; }
        .body { padding: 1mm 3.5mm 0; }
        .rows { width: 100%; border-collapse: collapse; }
        .rows td { padding: 1.15mm 0; vertical-align: bottom; }
        .n { width: 6mm; font-weight: 700; }
        .lab { white-space: nowrap; width: 1%; padding-right: 1.5mm; }
        .val { border-bottom: 1px dotted #222; }
        .lab2 { white-space: nowrap; width: 1%; padding: 0 1.5mm 0 3mm; }
        .val2 { width: 38mm; border-bottom: 1px dotted #222; }
        .note { margin: 1.5mm 0 0; font-size: 10px; line-height: 1.35; }
        .bar { margin-top: 1.5mm; background: #f0c400; text-align: center; font-weight: 700; line-height: 6mm; }
        .rules { margin: 1mm 0 0; padding-left: 4.5mm; font-size: 10px; line-height: 1.55; }
        .rules li { margin: 0; }
        .sign { width: 100%; border-collapse: collapse; margin-top: 7mm; }
        .sign td { width: 50%; text-align: center; font-size: 10px; vertical-align: bottom; padding: 0 6mm; }
        .line { border-top: 1px solid #111; padding-top: 1mm; }
        .pass { margin-top: 6mm; border-top: 1.2mm solid #0c2f6b; }
        .pass-name { background: #0c2f6b; color: #ffe14a; text-align: center; font-weight: 700; font-size: 14px; line-height: 7mm; }
        .pill { width: 28mm; margin: 1mm auto; background: #1f8f4e; color: #fff; text-align: center; font-weight: 700; line-height: 5.5mm; border-radius: 1mm; }
        .pass-grid { width: 100%; border-collapse: collapse; }
        .pass-grid td { padding: 0.8mm 3mm; vertical-align: middle; }
        @page { size: A4 portrait; margin: 0; }
        @media print { body { background: #fff; } .actions { display: none; } .page { margin: 0; } }
    </style>
</head>
<body>
@unless($pdf)
    <div class="actions"><button type="button" onclick="window.print()">প্রিন্ট করুন</button></div>
@endunless
<div class="page">
    @if($watermark)<img class="watermark" src="{{ $watermark }}" alt="">@endif
    <table class="top">
        <tr>
            <td class="logo">@if($logo)<img src="{{ $logo }}" alt="">@endif</td>
            <td class="title">
                <div class="bn">{{ $siteName }}</div>
                @if($siteNameEn)<div class="en">{{ $siteNameEn }}</div>@endif
                <div class="sub">{{ $address }}@if($eiin || $instituteCode)<br>{{ trim($eiin.($eiin && $instituteCode ? ' · ' : '').$instituteCode) }}@endif</div>
            </td>
            <td class="photo">
                <div class="box">
                    @if($photo)<img src="{{ $photo }}" alt="ছবি">@endif
                    <span class="cap">ছবি</span>
                </div>
            </td>
        </tr>
    </table>

    <div class="badge">ভর্তি আবেদন ফরম</div>
    <table class="meta">
        <tr>
            <td>ক্রমিক নং : <strong>{{ $application->ref_no }}</strong></td>
            <td class="r">তারিখ : {{ $application->created_at?->format('d-m-Y') }}</td>
        </tr>
    </table>

    <div class="body">
        <table class="rows">
            <tr><td class="n">১.</td><td class="lab">শিক্ষার্থীর নাম (বাংলায়)</td><td class="val" colspan="3">{{ $application->name_bn }}</td></tr>
            <tr><td></td><td class="lab">(ইংরেজিতে)</td><td class="val" colspan="3">{{ $application->name }}</td></tr>
            <tr><td class="n">২.</td><td class="lab">পিতার নাম (বাংলায়)</td><td class="val">{{ $fatherBn }}</td><td class="lab2">ফোন</td><td class="val2">{{ $application->father_phone }}</td></tr>
            <tr><td></td><td class="lab">(ইংরেজিতে)</td><td class="val" colspan="3">{{ $fatherEn }}</td></tr>
            <tr><td class="n">৩.</td><td class="lab">মাতার নাম (বাংলায়)</td><td class="val">{{ $motherBn }}</td><td class="lab2">মোবাইল</td><td class="val2">{{ $application->mother_phone }}</td></tr>
            <tr><td></td><td class="lab">(ইংরেজিতে)</td><td class="val" colspan="3">{{ $motherEn }}</td></tr>
            <tr><td class="n">৪.</td><td class="lab">পিতা মৃত হলে অভিভাবকের নাম</td><td class="val" colspan="3"></td></tr>
            <tr><td class="n">৫.</td><td class="lab">ঠিকানা</td><td class="val" colspan="3">{{ $application->present_address }}</td></tr>
            <tr><td></td><td class="lab">গ্রাম</td><td class="val"></td><td class="lab2">ডাকঘর</td><td class="val2"></td></tr>
            <tr><td></td><td class="lab">উপজেলা</td><td class="val"></td><td class="lab2">জেলা</td><td class="val2"></td></tr>
            <tr><td class="n">৬.</td><td class="lab">পিতার পেশা</td><td class="val"></td><td class="lab2">মাতার পেশা</td><td class="val2"></td></tr>
            <tr><td class="n">৭.</td><td class="lab">জন্ম তারিখ</td><td class="val">{{ $application->date_of_birth?->format('d-m-Y') }}</td><td class="lab2">রক্তের গ্রুপ</td><td class="val2"><strong>{{ $application->blood_group ?: '—' }}</strong></td></tr>
            <tr><td class="n">৮.</td><td class="lab">পূর্ব যে স্কুলে পড়েছেন</td><td class="val" colspan="3">{{ trim(($application->previous_school ?? '').' '.($application->previous_class ?? '')) }}</td></tr>
            <tr><td class="n">৯.</td><td class="lab">জন্ম নিবন্ধন নম্বর</td><td class="val" colspan="3">{{ $application->birth_certificate_no }}</td></tr>
            <tr><td class="n">১০.</td><td class="lab">ধর্ম</td><td class="val">{{ $application->religion }}</td><td class="lab2">শিক্ষাবর্ষ</td><td class="val2">{{ $sessionName }}</td></tr>
            <tr><td class="n">১১.</td><td class="lab">যে শ্রেণিতে ভর্তি হতে ইচ্ছুক</td><td class="val">{{ $application->schoolClass?->name }}</td><td class="lab2">রোল</td><td class="val2">{{ $application->exam_roll }}</td></tr>
            <tr><td class="n">১২.</td><td class="lab">জাতীয়তা</td><td class="val"></td><td class="lab2">মোবাইল</td><td class="val2">{{ $application->father_phone }}</td></tr>
            <tr><td class="n">১৩.</td><td class="lab">বয়স</td><td class="val">{{ $age ? $age.' বছর' : '' }}</td><td class="lab2">ইমেইল</td><td class="val2">{{ $application->email }}</td></tr>
        </table>

        <table class="family-photos">
            <tr>
                <td>
                    <div class="family-box">
                        @if(!empty($photo))<img src="{{ $photo }}" alt="শিক্ষার্থী">@endif
                        <span class="cap">ছবি</span>
                    </div>
                    <div class="family-label">শিক্ষার্থীর ছবি</div>
                </td>
                <td>
                    <div class="family-box">
                        @if(!empty($father_photo))<img src="{{ $father_photo }}" alt="পিতা">@endif
                        <span class="cap">ছবি</span>
                    </div>
                    <div class="family-label">পিতার ছবি</div>
                </td>
                <td>
                    <div class="family-box">
                        @if(!empty($mother_photo))<img src="{{ $mother_photo }}" alt="মাতা">@endif
                        <span class="cap">ছবি</span>
                    </div>
                    <div class="family-label">মাতার ছবি</div>
                </td>
            </tr>
        </table>

        <p class="note">আবেদনের সাথে শিক্ষার্থী, পিতা ও মাতার ছবি, জন্ম নিবন্ধন / সনদের কপি এবং পূর্ববর্তী প্রতিষ্ঠানের কাগজপত্র জমা দিতে হবে। দেওয়া তথ্য সত্য বলে অভিভাবক ঘোষণা করছেন।</p>
        <div class="bar">যাচাই অবশ্যই পালনীয়</div>
        <ol class="rules">
            <li>স্কুলের নিয়ম, পোশাক ও সময় মেনে চলতে হবে।</li>
            <li>পরীক্ষার ফি ও অন্যান্য ফি নির্ধারিত সময়ে পরিশোধ করতে হবে।</li>
            <li>ভর্তির তারিখ স্কুল থেকে জানানো হবে। এই ফরম পূরণে কোনো অগ্রাধিকার তৈরি হয় না।</li>
        </ol>

        <table class="sign">
            <tr>
                <td><div class="line">পিতা/অভিভাবকের স্বাক্ষর<br>মোবাইল নং</div></td>
                <td><div class="line">শিক্ষার্থীর স্বাক্ষর ও তারিখ<br>শ্রেণি শিক্ষকের স্বাক্ষর</div></td>
            </tr>
        </table>

        <div class="pass">
            <div class="pass-name">{{ $siteName }}</div>
            <div class="pill">প্রবেশ পত্র</div>
            <table class="pass-grid">
                <tr>
                    <td style="width:78%;">
                        <table class="rows">
                            <tr><td class="lab">নাম</td><td class="val">{{ $application->name_bn ?: $application->name }}</td></tr>
                            <tr><td class="lab">পিতার নাম</td><td class="val">{{ $application->father_name }}</td></tr>
                            <tr><td class="lab">পরীক্ষার তারিখ</td><td class="val"></td><td class="lab2">ক্রমিক নং</td><td class="val2">{{ $application->ref_no }}</td></tr>
                        </table>
                    </td>
                    <td>
                        <div class="box">
                            @if($photo)<img src="{{ $photo }}" alt="">@endif
                            <span class="cap">ছবি</span>
                        </div>
                    </td>
                </tr>
            </table>
        </div>
    </div>
</div>
</body>
</html>
