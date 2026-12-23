<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Result Sheet — {{ $matrix['class_name'] ?? '' }} — {{ $exam['name'] }}</title>
    <style>
        @if($fontFile)
        @font-face {
            font-family: "ReportBn";
            src: url("file:///{{ $fontFile }}") format("truetype");
        }
        @endif
        * { box-sizing: border-box; }
        body {
            margin: 0;
            color: #0f172a;
            font-family: "ReportBn", DejaVu Sans, sans-serif;
            font-size: 9.5px;
        }
        .head {
            width: 100%;
            border-bottom: 2px solid #0f2744;
            padding-bottom: 8px;
            margin-bottom: 8px;
        }
        .head td { vertical-align: middle; }
        .logo { width: 48px; height: 48px; }
        h1 { margin: 0; font-size: 16px; color: #0b1f38; }
        .muted { margin: 1px 0 0; color: #64748b; font-size: 9px; }
        .badge {
            text-align: right;
            border: 1px solid #c7d2e0;
            background: #eef2f7;
            padding: 6px 10px;
            width: 160px;
        }
        .badge span { display: block; font-size: 8px; letter-spacing: 1px; color: #64748b; font-weight: 700; }
        .badge strong { display: block; font-size: 12px; margin-top: 2px; }
        .meta { width: 100%; margin-bottom: 6px; border-collapse: separate; border-spacing: 4px 0; }
        .meta td {
            width: 25%;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            padding: 5px 7px;
            vertical-align: top;
        }
        .meta .label { color: #64748b; font-size: 8px; text-transform: uppercase; }
        .meta .value { font-weight: 700; font-size: 10px; margin-top: 1px; }
        .stats { margin: 0 0 6px; color: #334155; }
        .stats b { font-weight: 700; }
        .ok { color: #047857; }
        .bad { color: #be123c; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th, table.data td {
            border: 1px solid #94a3b8;
            padding: 3px 2px;
            text-align: center;
            vertical-align: middle;
        }
        table.data th {
            background: #0f2744;
            color: #fff;
            font-size: 8px;
            text-transform: uppercase;
        }
        table.data td.name { text-align: left; padding-left: 5px; font-weight: 600; white-space: nowrap; }
        table.data tr:nth-child(even) td { background: #f8fafc; }
        table.data tr.fail td { background: #fff1f2; }
        .warn { color: #be123c; font-weight: 700; }
        .strong { font-weight: 700; }
        .signs { width: 100%; margin-top: 28px; }
        .signs td { width: 25%; text-align: center; padding: 0 8px; }
        .signs .line { border-top: 1px solid #64748b; margin: 0 6px 4px; height: 0; }
        .note { margin-top: 10px; color: #64748b; font-size: 8px; }
    </style>
</head>
<body>
@php
    $subjects = $matrix['subjects'] ?? [];
    $rows = $matrix['rows'] ?? [];
    $stats = $matrix['stats'] ?? ['total' => 0, 'appeared' => 0, 'passed' => 0, 'failed' => 0];
    $mark = function ($row, $subjectId) {
        $cell = $row['subjects'][$subjectId] ?? null;
        if (! $cell) {
            return '—';
        }
        if (! empty($cell['is_absent'])) {
            return 'Ab';
        }
        if ($cell['marks'] === null) {
            return '—';
        }
        return $cell['marks'];
    };
    $isWarn = function ($row, $subjectId) {
        $cell = $row['subjects'][$subjectId] ?? null;
        if (! $cell) {
            return false;
        }
        if (! empty($cell['is_absent'])) {
            return true;
        }
        return $cell['marks'] !== null && empty($cell['passed']);
    };
@endphp

<table class="head">
    <tr>
        <td style="width:56px;">
            @if($logoData)
                <img class="logo" src="{{ $logoData }}" alt="">
            @endif
        </td>
        <td>
            <h1>{{ $school['name'] }}</h1>
            @if(($school['address'] ?? '') !== '')
                <p class="muted">{{ $school['address'] }}</p>
            @endif
            @if(($school['meta'] ?? '') !== '')
                <p class="muted">{{ $school['meta'] }}</p>
            @endif
        </td>
        <td class="badge">
            <span>RESULT SHEET</span>
            <strong>{{ $matrix['class_name'] ?? '—' }}</strong>
        </td>
    </tr>
</table>

<table class="meta">
    <tr>
        <td>
            <div class="label">Examination</div>
            <div class="value">{{ $exam['name'] }}</div>
        </td>
        <td>
            <div class="label">Session</div>
            <div class="value">{{ $exam['session_name'] ?? '—' }}</div>
        </td>
        <td>
            <div class="label">Full marks / Pass</div>
            <div class="value">{{ $exam['full_marks'] }} / {{ $exam['pass_marks'] }}</div>
        </td>
        <td>
            <div class="label">Generated</div>
            <div class="value">{{ $generated_at }}</div>
        </td>
    </tr>
</table>

<p class="stats">
    Students: <b>{{ $stats['total'] }}</b>
    &nbsp;&nbsp; Appeared: <b>{{ $stats['appeared'] }}</b>
    &nbsp;&nbsp; <span class="ok">Passed: <b>{{ $stats['passed'] }}</b></span>
    &nbsp;&nbsp; <span class="bad">Failed: <b>{{ $stats['failed'] }}</b></span>
</p>

<table class="data">
    <thead>
        <tr>
            <th>SL</th>
            <th>Roll</th>
            <th style="text-align:left;padding-left:5px;">Student name</th>
            @foreach($subjects as $sub)
                <th>{{ $sub['code'] ?: $sub['name'] }}</th>
            @endforeach
            <th>Total</th>
            <th>GPA</th>
            <th>Rank</th>
            <th>Result</th>
        </tr>
    </thead>
    <tbody>
        @forelse($rows as $i => $row)
            <tr class="{{ !empty($row['has_marks']) && empty($row['passed']) ? 'fail' : '' }}">
                <td>{{ $i + 1 }}</td>
                <td>{{ $row['roll_no'] ?? '—' }}</td>
                <td class="name">
                    {{ $row['name'] }}
                    @if(!empty($row['section_name']))
                        <span class="muted">({{ $row['section_name'] }})</span>
                    @endif
                </td>
                @foreach($subjects as $sub)
                    <td class="{{ $isWarn($row, $sub['id']) ? 'warn' : '' }}">{{ $mark($row, $sub['id']) }}</td>
                @endforeach
                <td class="strong">{{ !empty($row['has_marks']) ? $row['total'] : '—' }}</td>
                <td class="strong">{{ !empty($row['has_marks']) ? $row['gpa'] : '—' }}</td>
                <td>{{ $row['rank'] ?? '—' }}</td>
                <td class="strong">
                    @if(!empty($row['has_marks']))
                        {{ !empty($row['passed']) ? 'Passed' : 'Failed' }}
                    @else
                        —
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="{{ 6 + count($subjects) }}">No students in this class.</td>
            </tr>
        @endforelse
    </tbody>
</table>

<table class="signs">
    <tr>
        <td><div class="line"></div>Prepared by</td>
        <td><div class="line"></div>Checked by</td>
        <td><div class="line"></div>Controller of Examinations</td>
        <td><div class="line"></div>Principal / Headmaster</td>
    </tr>
</table>

<p class="note">Ab = Absent · Subject columns show obtained marks · Rank is among passed students only.</p>
</body>
</html>
