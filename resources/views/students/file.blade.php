@php
    $v = fn ($value) => filled($value) ? e($value) : '—';
    $title = fn ($value) => filled($value) ? e(ucwords(str_replace('_', ' ', (string) $value))) : '—';
    $dob = $student->date_of_birth?->format('d M Y');
    $age = $student->date_of_birth?->age;
    $admitted = $student->admitted_on?->format('d M Y');
    $classLine = trim(($student->schoolClass?->name ?? '').($student->section ? ' - '.$student->section->name : ''));
@endphp
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <title>রেজিস্ট্রেশন কার্ড — {{ $student->name }} ({{ $student->student_uid }})</title>
    <style>
        @if($pdf)
        @font-face {
            font-family: "Noto Bengali";
            src: url("file:///{{ str_replace('\\', '/', resource_path('fonts/NotoSansBengali-Regular.ttf')) }}") format("truetype");
        }
        @endif
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body {
            background: #e8edf5;
            color: #1e293b;
            font-family: "Noto Bengali", "Segoe UI", Arial, sans-serif;
            font-size: 11px;
            line-height: 1.4;
        }
        .actions { width: 210mm; margin: 10px auto 0; text-align: right; }
        .actions a, .actions button {
            display: inline-block;
            padding: 9px 16px;
            border: 0;
            border-radius: 4px;
            background: #0b3d6e;
            color: #fff;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            font-size: 13px;
            margin-left: 6px;
        }
        .actions a.secondary { background: #124a78; }
        .page {
            width: 210mm;
            min-height: 297mm;
            margin: 10px auto 18px;
            background: #fff;
            position: relative;
            overflow: hidden;
            border: 1px solid #cfd8e3;
        }
        .banner {
            background: #0b3d6e;
            color: #fff;
            text-align: center;
            padding: 10px 14px 8px;
        }
        .banner .doc {
            margin: 0;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.06em;
        }
        .banner .school {
            margin: 4px 0 0;
            font-size: 16px;
            font-weight: 800;
            line-height: 1.25;
        }
        .banner .en {
            margin: 2px 0 0;
            font-size: 11px;
            font-weight: 600;
            opacity: 0.92;
        }
        .banner .meta {
            margin: 4px 0 0;
            font-size: 9px;
            opacity: 0.88;
        }
        .gold { height: 3px; background: #c9a227; }

        .header-row {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 1px solid #cfd8e3;
        }
        .header-row td {
            vertical-align: middle;
            padding: 10px 14px;
        }
        .logo {
            width: 52px;
            height: 52px;
            border-radius: 4px;
            object-fit: contain;
            background: #f4f8fb;
            border: 1px solid #cfd8e3;
        }
        .logo-ph {
            width: 52px;
            height: 52px;
            border-radius: 4px;
            background: #0b3d6e;
            color: #fff;
            text-align: center;
            line-height: 52px;
            font-weight: 800;
            font-size: 18px;
        }
        .issued {
            text-align: right;
            white-space: nowrap;
            color: #6b7785;
            font-size: 9.5px;
            font-weight: 600;
        }
        .issued strong {
            display: block;
            color: #0b3d6e;
            font-size: 11px;
            margin-bottom: 2px;
        }

        .identity {
            width: 100%;
            border-collapse: collapse;
            background: #f4f8fb;
            border-bottom: 1px solid #cfd8e3;
        }
        .identity td {
            vertical-align: top;
            padding: 12px 14px;
        }
        .photo {
            width: 28mm;
            height: 34mm;
            object-fit: cover;
            object-position: top;
            border: 2px solid #cfd8e3;
            border-radius: 4px;
            background: #fff;
        }
        .photo-ph {
            width: 28mm;
            height: 34mm;
            border: 2px solid #cfd8e3;
            border-radius: 4px;
            background: #e8eef5;
            color: #64748b;
            font-size: 22px;
            font-weight: 800;
            text-align: center;
            line-height: 34mm;
        }
        .who h2 {
            margin: 0;
            font-size: 18px;
            color: #0b3d6e;
            line-height: 1.2;
            font-weight: 800;
        }
        .who .en-name {
            margin: 2px 0 0;
            font-size: 11px;
            color: #6b7785;
            font-weight: 600;
        }
        .chips {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        .chips td {
            width: 50%;
            padding: 4px 5px 0 0;
            vertical-align: top;
        }
        .chip {
            border: 1px solid #cfd8e3;
            border-radius: 4px;
            background: #fff;
            padding: 5px 8px;
        }
        .chip .k {
            display: block;
            font-size: 8px;
            color: #6b7785;
            font-weight: 600;
            margin-bottom: 1px;
        }
        .chip .d {
            display: block;
            font-size: 11px;
            color: #0f172a;
            font-weight: 700;
        }

        .body { padding: 10px 14px 14px; }
        .section { margin-top: 10px; }
        .section:first-child { margin-top: 0; }
        .section-title {
            margin: 0;
            padding: 7px 10px;
            background: #0b3d6e;
            color: #fff;
            font-size: 11px;
            font-weight: 700;
            border: 1px solid #0b3d6e;
            border-bottom: 0;
        }
        table.info {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #cfd8e3;
        }
        table.info th,
        table.info td {
            border: 1px solid #cfd8e3;
            padding: 6px 8px;
            vertical-align: middle;
            text-align: left;
            font-size: 10.5px;
        }
        table.info th {
            width: 18%;
            background: #e8eef5;
            color: #0b3d6e;
            font-weight: 700;
            white-space: nowrap;
        }
        table.info td {
            width: 32%;
            background: #fff;
            color: #1e293b;
            font-weight: 600;
        }
        table.info tr:nth-child(even) td {
            background: #f8fafc;
        }
        table.info td.full { width: 82%; }

        .parent-photos {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }
        .parent-photos td {
            width: 50%;
            text-align: center;
            padding: 6px 8px;
            border: 1px solid #cfd8e3;
            background: #f8fafc;
        }
        .parent-photos img {
            width: 24mm;
            height: 28mm;
            object-fit: cover;
            border: 1px solid #cfd8e3;
            border-radius: 3px;
            background: #fff;
        }
        .parent-photos .ph {
            width: 24mm;
            height: 28mm;
            margin: 0 auto;
            border: 1px dashed #94a3b8;
            background: #fff;
            color: #94a3b8;
            font-size: 9px;
            line-height: 28mm;
        }
        .parent-photos .lbl {
            margin-top: 3px;
            font-size: 9px;
            color: #6b7785;
            font-weight: 600;
        }

        .footer {
            width: 100%;
            border-collapse: collapse;
            margin-top: 18px;
        }
        .footer td {
            width: 33%;
            text-align: center;
            font-size: 10px;
            color: #334155;
            vertical-align: bottom;
            padding: 0 8px;
            font-weight: 600;
        }
        .footer .line {
            border-top: 1px solid #0b3d6e;
            margin-top: 28px;
            padding-top: 4px;
        }
        .note {
            margin-top: 10px;
            font-size: 9px;
            color: #6b7785;
            text-align: center;
        }
        .wm {
            position: absolute;
            left: 50%;
            top: 48%;
            width: 90mm;
            margin-left: -45mm;
            opacity: 0.06;
            pointer-events: none;
        }
        @page { size: A4 portrait; margin: 0; }
        @media print {
            body { background: #fff; }
            .actions { display: none !important; }
            .page { margin: 0; border: 0; }
        }
    </style>
</head>
<body>
@unless($pdf)
<div class="actions">
    <a class="secondary" href="{{ route('print.student-file.pdf', $student) }}">PDF ডাউনলোড</a>
    <button type="button" onclick="window.print()">প্রিন্ট</button>
</div>
@endunless

<div class="page">
    @if($watermark)<img class="wm" src="{{ $watermark }}" alt="">@endif

    <div class="banner">
        <p class="doc">রেজিস্ট্রেশন কার্ড</p>
        <p class="school">{{ $siteName }}</p>
        @if($siteNameEn)<p class="en">{{ $siteNameEn }}</p>@endif
        <p class="meta">
            {{ $address !== '' ? $address : '—' }}
            @if($eiin || $phone)
                ·
                @if($eiin)EIIN: {{ $eiin }}@endif
                @if($eiin && $phone) · @endif
                @if($phone)ফোন: {{ $phone }}@endif
            @endif
        </p>
    </div>
    <div class="gold"></div>

    <table class="header-row">
        <tr>
            <td style="width: 60px;">
                @if($logo)
                    <img class="logo" src="{{ $logo }}" alt="">
                @else
                    <div class="logo-ph">{{ mb_substr($siteName, 0, 1) }}</div>
                @endif
            </td>
            <td>
                <strong style="color:#0b3d6e;font-size:12px;">শিক্ষার্থী ফাইল / অফিস কপি</strong>
            </td>
            <td class="issued" style="width: 130px;">
                <strong>ইস্যুর তারিখ</strong>
                {{ now()->format('d M Y') }}
            </td>
        </tr>
    </table>

    <table class="identity">
        <tr>
            <td style="width: 32mm;">
                @if($photo)
                    <img class="photo" src="{{ $photo }}" alt="">
                @else
                    <div class="photo-ph">{{ mb_substr($student->name ?: '?', 0, 1) }}</div>
                @endif
            </td>
            <td class="who">
                <h2>{{ $student->name_bn ?: $student->name }}</h2>
                @if($student->name_bn && $student->name_bn !== $student->name)
                    <p class="en-name">{{ $student->name }}</p>
                @elseif(! $student->name_bn && $student->name)
                    <p class="en-name">{{ $student->name }}</p>
                @endif
                <table class="chips">
                    <tr>
                        <td><div class="chip"><span class="k">আইডি</span><span class="d">{{ $v($student->student_uid) }}</span></div></td>
                        <td><div class="chip"><span class="k">ক্লাস</span><span class="d">{{ $v($classLine) }}</span></div></td>
                    </tr>
                    <tr>
                        <td><div class="chip"><span class="k">রোল</span><span class="d">{{ $v($student->roll_no) }}</span></div></td>
                        <td><div class="chip"><span class="k">সেশন</span><span class="d">{{ $v($student->academicSession?->name) }}</span></div></td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="body">
        <div class="section">
            <p class="section-title">একাডেমিক তথ্য</p>
            <table class="info">
                <tr>
                    <th>সেশন</th>
                    <td>{{ $v($student->academicSession?->name) }}</td>
                    <th>ক্লাস</th>
                    <td>{{ $v($student->schoolClass?->name) }}</td>
                </tr>
                <tr>
                    <th>সেকশন</th>
                    <td>{{ $v($student->section?->name) }}</td>
                    <th>শিফট</th>
                    <td>{{ $v($student->shift?->name) }}</td>
                </tr>
                <tr>
                    <th>গ্রুপ</th>
                    <td>{{ $v($student->group?->name) }}</td>
                    <th>রোল নং</th>
                    <td>{{ $v($student->roll_no) }}</td>
                </tr>
                <tr>
                    <th>ভর্তির তারিখ</th>
                    <td>{{ $v($admitted) }}</td>
                    <th>স্ট্যাটাস</th>
                    <td>{{ $title($student->status) }}</td>
                </tr>
            </table>
        </div>

        <div class="section">
            <p class="section-title">ব্যক্তিগত তথ্য</p>
            <table class="info">
                <tr>
                    <th>লিঙ্গ</th>
                    <td>{{ $title($student->gender) }}</td>
                    <th>জন্ম তারিখ</th>
                    <td>{{ $v($dob) }}{{ $age ? ' ('.$age.' বছর)' : '' }}</td>
                </tr>
                <tr>
                    <th>রক্তের গ্রুপ</th>
                    <td>{{ $v($student->blood_group) }}</td>
                    <th>ধর্ম</th>
                    <td>{{ $v($student->religion) }}</td>
                </tr>
                <tr>
                    <th>জন্ম নিবন্ধন</th>
                    <td>{{ $v($student->birth_certificate_no) }}</td>
                    <th>মোবাইল</th>
                    <td>{{ $v($student->phone) }}</td>
                </tr>
                <tr>
                    <th>ইমেইল</th>
                    <td class="full" colspan="3">{{ $v($student->email) }}</td>
                </tr>
                <tr>
                    <th>মেডিকেল নোট</th>
                    <td class="full" colspan="3">{{ $v($student->medical_notes) }}</td>
                </tr>
            </table>
        </div>

        <div class="section">
            <p class="section-title">ঠিকানা</p>
            <table class="info">
                <tr>
                    <th>বর্তমান</th>
                    <td class="full" colspan="3">{{ $v($student->present_address) }}</td>
                </tr>
                <tr>
                    <th>গ্রাম</th>
                    <td>{{ $v($student->village) }}</td>
                    <th>ডাকঘর</th>
                    <td>{{ $v($student->post_office) }}</td>
                </tr>
                <tr>
                    <th>উপজেলা</th>
                    <td>{{ $v($student->upazila) }}</td>
                    <th>জেলা</th>
                    <td>{{ $v($student->district) }}</td>
                </tr>
                <tr>
                    <th>স্থায়ী</th>
                    <td class="full" colspan="3">{{ $v($student->permanent_address) }}</td>
                </tr>
            </table>
        </div>

        <div class="section">
            <p class="section-title">পরিবার ও অভিভাবক</p>
            <table class="parent-photos">
                <tr>
                    <td>
                        @if(!empty($father_photo))
                            <img src="{{ $father_photo }}" alt="Father">
                        @else
                            <div class="ph">পিতা</div>
                        @endif
                        <div class="lbl">পিতার ছবি</div>
                    </td>
                    <td>
                        @if(!empty($mother_photo))
                            <img src="{{ $mother_photo }}" alt="Mother">
                        @else
                            <div class="ph">মাতা</div>
                        @endif
                        <div class="lbl">মাতার ছবি</div>
                    </td>
                </tr>
            </table>
            <table class="info">
                <tr>
                    <th>পিতার নাম</th>
                    <td>{{ $v($student->father_name) }}</td>
                    <th>পিতার ফোন</th>
                    <td>{{ $v($student->father_phone) }}</td>
                </tr>
                <tr>
                    <th>পিতার NID</th>
                    <td>{{ $v($student->father_nid) }}</td>
                    <th>পেশা</th>
                    <td>{{ $v($student->father_occupation) }}</td>
                </tr>
                <tr>
                    <th>মাতার নাম</th>
                    <td>{{ $v($student->mother_name) }}</td>
                    <th>মাতার ফোন</th>
                    <td>{{ $v($student->mother_phone) }}</td>
                </tr>
                <tr>
                    <th>মাতার NID</th>
                    <td>{{ $v($student->mother_nid) }}</td>
                    <th>পেশা</th>
                    <td>{{ $v($student->mother_occupation) }}</td>
                </tr>
                <tr>
                    <th>অভিভাবক</th>
                    <td>{{ $v($student->guardian_name) }}{{ $student->guardian_relation ? ' ('.e($student->guardian_relation).')' : '' }}</td>
                    <th>ফোন</th>
                    <td>{{ $v($student->guardian_phone) }}</td>
                </tr>
                <tr>
                    <th>জরুরি যোগাযোগ</th>
                    <td>{{ $v($student->emergency_name) }}{{ $student->emergency_relation ? ' ('.e($student->emergency_relation).')' : '' }}</td>
                    <th>ফোন</th>
                    <td>{{ $v($student->emergency_phone) }}</td>
                </tr>
            </table>
        </div>

        <div class="section">
            <p class="section-title">পূর্ববর্তী স্কুল</p>
            <table class="info">
                <tr>
                    <th>স্কুল</th>
                    <td class="full" colspan="3">{{ $v($student->previous_school) }}</td>
                </tr>
                <tr>
                    <th>শেষ ক্লাস</th>
                    <td>{{ $v($student->previous_class) }}</td>
                    <th>বছর</th>
                    <td>{{ $v($student->previous_year) }}</td>
                </tr>
                <tr>
                    <th>ফলাফল / GPA</th>
                    <td>{{ $v($student->previous_result) }}</td>
                    <th>TC নং</th>
                    <td>{{ $v($student->previous_tc_no) }}</td>
                </tr>
                <tr>
                    <th>নোট</th>
                    <td class="full" colspan="3">{{ $v($student->previous_notes) }}</td>
                </tr>
            </table>
        </div>

        <table class="footer">
            <tr>
                <td><div class="line">অভিভাবকের স্বাক্ষর</div></td>
                <td><div class="line">শ্রেণি শিক্ষক</div></td>
                <td><div class="line">প্রধান শিক্ষক</div></td>
            </tr>
        </table>
        <p class="note">এই রেজিস্ট্রেশন কার্ড / শিক্ষার্থী ফাইল স্কুল ম্যানেজমেন্ট সিস্টেম থেকে তৈরি।</p>
    </div>
</div>

@unless($pdf)
@if(!empty($autoprint))
<script>
    window.addEventListener('load', function () {
        setTimeout(function () { window.print(); }, 350);
    });
</script>
@endif
@endunless
</body>
</html>
