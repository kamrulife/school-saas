<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\Student;
use App\Services\SiteSettings;
use App\Services\WebsiteSettings;
use Inertia\Inertia;
use Inertia\Response;

class AdmitScanController extends Controller
{
    public function __invoke(Exam $exam, string $uid): Response
    {
        $student = Student::with(['schoolClass:id,name', 'section:id,name', 'group:id,name', 'academicSession:id,name'])
            ->where('student_uid', $uid)
            ->where('status', 'active')
            ->firstOrFail();

        abort_unless(
            ! $exam->school_class_id || (int) $exam->school_class_id === (int) $student->school_class_id,
            404
        );

        $exam->loadMissing(['academicSession:id,name', 'routines' => fn ($q) => $q->with('subject:id,name')->orderBy('exam_date')->orderBy('starts_at')]);

        $web = app(WebsiteSettings::class);
        $settings = app(SiteSettings::class);

        return Inertia::render('Site/AdmitScan', [
            'title' => 'প্রবেশ পত্র',
            'school' => [
                'name' => $web->schoolName(),
                'logo' => $settings->url($settings->get('favicon')) ?: $settings->url($settings->get('header_logo')),
            ],
            'exam' => [
                'name' => $exam->name,
                'session' => (string) ($exam->academicSession?->name ?? ''),
                'starts_on' => $exam->starts_on?->format('d/m/Y'),
                'ends_on' => $exam->ends_on?->format('d/m/Y'),
            ],
            'student' => [
                'name' => $student->name_bn ?: $student->name,
                'uid' => $student->student_uid,
                'father' => (string) ($student->father_name ?? ''),
                'mother' => (string) ($student->mother_name ?? ''),
                'class_name' => (string) ($student->schoolClass?->name ?? ''),
                'section_name' => (string) ($student->section?->name ?? ''),
                'group' => (string) ($student->group?->name ?? ''),
                'roll_no' => $student->roll_no === null ? '' : (string) $student->roll_no,
                'session' => (string) ($student->academicSession?->name ?? ''),
                'photo_url' => $student->photoUrl(),
            ],
            'routines' => $exam->routines->map(fn ($r) => [
                'subject' => $r->subject?->name,
                'date' => $r->exam_date?->format('d/m/Y'),
                'time' => trim(substr((string) $r->starts_at, 0, 5).(($r->ends_at ? ' – '.substr((string) $r->ends_at, 0, 5) : ''))),
                'room' => (string) ($r->room ?? ''),
            ])->values(),
        ]);
    }
}
