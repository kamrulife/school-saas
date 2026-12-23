<?php

namespace App\Services;

use App\Models\DocumentTemplate;
use App\Models\Exam;
use App\Models\ExamRoutine;
use App\Models\Student;

class DocumentRenderer
{
    /** @var list<string> */
    private const HTML_KEYS = ['student_photo', 'logo', 'signature', 'qr_code', 'subject_list_table'];

    public function __construct(
        private readonly SiteSettings $settings,
        private readonly QrSvg $qr,
    ) {}

    /** @return array<string, string> */
    public function context(Student $student, ?Exam $exam = null, ?DocumentTemplate $template = null): array
    {
        $student->loadMissing(['schoolClass', 'section', 'academicSession']);

        $seat = trim(
            ($student->schoolClass?->name ?? '').
            ($student->section ? '-'.$student->section->name : '').
            ($student->roll_no ? '-'.$student->roll_no : ''),
            '-'
        );

        $site = $this->settings->payload();
        $photo = $student->photoUrl();
        $photoSize = max(20, (int) ($template?->photo_size ?: 100));
        $round = (int) ($template?->photo_style) === 2;
        $photoStyle = 'width:'.$photoSize.'px;height:auto;max-width:'.$photoSize.'px;object-fit:cover;'.($round ? 'border-radius:50%;' : '');

        $base = [
            'school_name' => (string) $site['site_name'],
            'school_address' => (string) ($this->settings->get('school_address') ?: ''),
            'institute_email' => (string) ($this->settings->get('school_email') ?: ''),
            'institute_mobile_no' => (string) ($this->settings->get('school_phone') ?: ''),
            'mobileno' => (string) ($student->phone ?: $this->settings->get('school_phone') ?: ''),
            'email' => (string) ($student->email ?? ''),
            'name' => (string) $student->name,
            'name_bn' => (string) ($student->name_bn ?: $student->name),
            'student_uid' => (string) $student->student_uid,
            'serial_no' => (string) $student->student_uid,
            'roll_no' => (string) ($student->roll_no ?? ''),
            'class' => (string) ($student->schoolClass?->name ?? ''),
            'section' => (string) ($student->section?->name ?? ''),
            'session' => (string) ($student->academicSession?->name ?? ''),
            'father_name' => (string) ($student->father_name ?? ''),
            'mother_name' => (string) ($student->mother_name ?? ''),
            'date_of_birth' => (string) ($student->date_of_birth?->format('d-m-Y') ?? ''),
            'admitted_on' => (string) ($student->admitted_on?->toDateString() ?? ''),
            'village' => (string) ($student->village ?? ''),
            'post_office' => (string) ($student->post_office ?? ''),
            'upazila' => (string) ($student->upazila ?? ''),
            'district' => (string) ($student->district ?? ''),
            'address' => (string) ($student->present_address ?? ''),
            'present_address' => (string) ($student->present_address ?? ''),
            'permanent_address' => (string) ($student->permanent_address ?? ''),
            'religion' => (string) ($student->religion ?? ''),
            'blood_group' => (string) ($student->blood_group ?? ''),
            'exam_name' => (string) ($exam?->name ?? ''),
            'exam_starts' => (string) ($exam?->starts_on?->toDateString() ?? ''),
            'exam_ends' => (string) ($exam?->ends_on?->toDateString() ?? ''),
            'seat' => $seat,
            'gpa' => '',
            'today' => now()->format('d / m / Y'),
            'date_d' => now()->format('d'),
            'date_m' => now()->format('m'),
            'date_y' => now()->format('Y'),
            'year' => (string) now()->year,
            'gender' => (string) ($student->gender ?? ''),
            'expiry_date' => (string) ($student->card_expires_on?->format('d-m-Y') ?? ''),
            'student_photo' => $photo
                ? '<img class="stu-photo'.($round ? ' rounded' : '').'" src="'.e($photo).'" alt="" width="'.$photoSize.'" style="'.$photoStyle.'">'
                : '',
            'logo' => ($url = $template?->logoUrl())
                ? '<img src="'.e($url).'" alt="" style="max-height:72px;width:auto">'
                : '',
            'signature' => ($url = $template?->signatureUrl())
                ? '<img src="'.e($url).'" alt="" style="max-height:48px;width:auto">'
                : '',
            'qr_code' => ($template === null || $template->show_qr)
                ? $this->qr->render($this->qrPayload($student, $template), 80)
                : '',
            'subject_list_table' => $this->subjectTable($exam),
        ];

        $base['institute_name'] = $base['school_name'];
        $base['institute_address'] = $base['school_address'];
        $base['print_date'] = $base['today'];
        $base['register_no'] = $base['serial_no'];
        $base['roll'] = $base['roll_no'];
        $base['birthday'] = $base['date_of_birth'];
        $base['admission_date'] = $base['admitted_on'];
        $base['category'] = $base['session'];
        $base['result_status'] = $base['gpa'] !== '' ? $base['gpa'] : '—';

        return $base;
    }

    public function fill(?string $text, array $context): string
    {
        $out = (string) $text;
        $html = str_contains($out, '<');

        foreach ($context as $key => $value) {
            $safe = ($html && ! in_array($key, self::HTML_KEYS, true)) ? e((string) $value) : (string) $value;
            $out = str_replace('{'.$key.'}', $safe, $out);
        }

        return $out;
    }

    /** @return array<string, mixed> */
    public function payload(DocumentTemplate $template, Student $student, ?Exam $exam = null): array
    {
        $ctx = $this->context($student, $exam, $template);
        if ($template->school_address) {
            $ctx['school_address'] = $template->school_address;
            $ctx['institute_address'] = $template->school_address;
        }
        $ctx['title'] = (string) $template->title;

        return [
            'id' => $student->id,
            'photo_url' => $student->photoUrl(),
            'qr' => $ctx['qr_code'],
            'title' => $this->fill($template->title, $ctx),
            'body' => $this->fill($template->body, $ctx),
            'footer' => $this->fill($template->footer, $ctx),
            'sign_left' => $this->fill($template->sign_left ?: 'Controller of examinations', $ctx),
            'wish_text' => $this->fill($template->wish_text ?: 'I wish him/her all the success in life.', $ctx),
            'fields' => $ctx,
        ];
    }

    private function qrPayload(Student $student, ?DocumentTemplate $template): string
    {
        $field = $template?->qr_field ?: 'register_no';

        $value = match ($field) {
            'name' => (string) $student->name,
            'birthday' => (string) ($student->date_of_birth?->format('d-m-Y') ?? ''),
            'roll' => (string) ($student->roll_no ?? ''),
            default => (string) $student->student_uid,
        };

        return ucfirst(str_replace('_', ' ', $field)).' - '.$value;
    }

    private function subjectTable(?Exam $exam): string
    {
        $rows = $exam
            ? ExamRoutine::query()
                ->with('subject')
                ->where('exam_id', $exam->id)
                ->orderBy('exam_date')
                ->orderBy('starts_at')
                ->get()
            : collect();

        $html = '<table class="subject-table" style="width:100%;border-collapse:collapse;font-family:Arial,sans-serif;font-size:12px">';
        $html .= '<thead><tr>';
        foreach (['Subject', 'Date', 'Time', 'Hall Room'] as $head) {
            $html .= '<th style="border:1px solid #333;padding:4px 6px;text-align:left">'.$head.'</th>';
        }
        $html .= '</tr></thead><tbody>';

        if ($rows->isEmpty()) {
            $html .= '<tr><td colspan="4" style="border:1px solid #333;padding:8px;text-align:center">No information available</td></tr>';
        } else {
            foreach ($rows as $row) {
                $start = $row->starts_at ? substr((string) $row->starts_at, 0, 5) : '';
                $end = $row->ends_at ? substr((string) $row->ends_at, 0, 5) : '';
                $time = trim($start.($start && $end ? ' To '.$end : $end));
                $html .= '<tr>';
                $html .= '<td style="border:1px solid #333;padding:4px 6px">'.e($row->subject?->name ?? '').'</td>';
                $html .= '<td style="border:1px solid #333;padding:4px 6px">'.e(optional($row->exam_date)->format('d-m-Y') ?? '').'</td>';
                $html .= '<td style="border:1px solid #333;padding:4px 6px">'.e($time).'</td>';
                $html .= '<td style="border:1px solid #333;padding:4px 6px">'.e((string) ($row->room ?? '')).'</td>';
                $html .= '</tr>';
            }
        }

        return $html.'</tbody></table>';
    }
}
