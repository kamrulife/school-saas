<?php

namespace App\Support;

use App\Models\Exam;
use App\Models\Grade;
use App\Models\Student;
use App\Services\BarcodeSvg;
use App\Services\QrSvg;
use App\Services\SiteSettings;
use App\Services\WebsiteSettings;

/** Board-style academic transcript shared by the result page and the printable marksheet. */
class AcademicTranscript
{
    /**
     * @param  array{rows: list<array<string, mixed>>, gpa: float|null, failed: bool}  $sheet
     * @return array<string, mixed>
     */
    public static function present(Exam $exam, Student $student, array $sheet): array
    {
        $student->loadMissing(['schoolClass:id,name', 'section:id,name', 'group:id,name', 'academicSession:id,name']);
        $exam->loadMissing('academicSession:id,name');

        $settings = app(SiteSettings::class);
        $web = app(WebsiteSettings::class);
        $school = $settings->get('site_name') ?: config('app.name');
        $logo = $settings->url($settings->get('favicon')) ?: $settings->url($settings->get('header_logo'));
        $published = $exam->published_at ?? $exam->ends_on;

        $rows = [];
        $no = 0;

        foreach ($sheet['rows'] as $row) {
            $no++;
            $absent = (bool) ($row['is_absent'] ?? false);
            $rows[] = [
                'no' => $no,
                'subject' => (string) ($row['subject'] ?? ''),
                'grade' => $absent ? 'F' : (string) ($row['grade'] ?? ''),
                'point' => $absent ? '0.00' : self::point($row['point'] ?? null),
            ];
        }

        if ($rows === []) {
            $rows[] = ['no' => '', 'subject' => '', 'grade' => '', 'point' => ''];
        }

        $gpa = number_format((float) ($sheet['gpa'] ?? 0), 2);
        $uid = (string) ($student->student_uid ?? $student->id);
        $qr = app(QrSvg::class)->render(url('/id/'.$uid), 160);
        $barcode = app(BarcodeSvg::class)->render($uid !== '' ? $uid : (string) $student->id, 2, 42);

        return [
            'school_name' => $school,
            'country' => 'BANGLADESH',
            'codes' => trim(implode('   ', array_filter([$web->get('web_eiin'), $web->get('web_college_code')]))),
            'logo' => $logo,
            'signature' => $settings->url($settings->get('marksheet_signature')),
            'watermark' => $settings->url($settings->get('marksheet_watermark')),
            'exam_name' => $exam->name,
            'session' => (string) ($exam->academicSession?->name ?? $student->academicSession?->name ?? ''),
            'serial' => (string) ($student->student_uid ?? ''),
            'qr' => $qr,
            'barcode' => $barcode,
            'published_on' => $published ? $published->format('F d, Y') : '',
            'student' => [
                'name' => $student->name,
                'father' => (string) ($student->father_name ?? ''),
                'mother' => (string) ($student->mother_name ?? ''),
                'institution' => $school,
                'class_name' => trim(($student->schoolClass?->name ?? '').($student->section?->name ? ' - '.$student->section->name : '')),
                'type' => 'Regular',
                'roll_no' => $student->roll_no === null ? '' : (string) $student->roll_no,
                'student_id' => (string) ($student->student_uid ?? ''),
                'group' => (string) ($student->group?->name ?? ''),
                'dob' => $student->date_of_birth?->format('d/m/Y') ?? '',
            ],
            'scale' => self::scale(),
            'rows' => $rows,
            'additional' => ['no' => '', 'subject' => '', 'grade' => '', 'point' => '', 'above' => ''],
            'gpa_without' => $gpa,
            'gpa' => $gpa,
        ];
    }

    /** @return list<array{grade: string, interval: string, point: string}> */
    private static function scale(): array
    {
        $grades = Grade::query()->orderByDesc('min_percent')->get();
        $top = 100;
        $scale = [];

        foreach ($grades as $grade) {
            $low = (int) round((float) $grade->min_percent);
            $scale[] = [
                'grade' => $grade->name,
                'interval' => ($low < 10 ? sprintf('%02d', $low) : (string) $low).'-'.$top,
                'point' => number_format((float) $grade->point, 2),
            ];
            $top = max(0, $low - 1);
        }

        return $scale;
    }

    private static function point(mixed $point): string
    {
        return $point === null || $point === '' ? '' : number_format((float) $point, 2);
    }
}
