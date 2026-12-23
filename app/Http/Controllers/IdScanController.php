<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Services\SiteSettings;
use App\Services\WebsiteSettings;
use Inertia\Inertia;
use Inertia\Response;

class IdScanController extends Controller
{
    public function __invoke(string $uid): Response
    {
        $student = Student::with(['schoolClass:id,name', 'section:id,name', 'academicSession:id,name'])
            ->where('student_uid', $uid)
            ->where('status', 'active')
            ->firstOrFail();

        $web = app(WebsiteSettings::class);
        $settings = app(SiteSettings::class);

        return Inertia::render('Site/IdScan', [
            'title' => 'Student ID',
            'school' => [
                'name' => $web->schoolName(),
                'logo' => $settings->url($settings->get('favicon')) ?: $settings->url($settings->get('header_logo')),
                'phone' => (string) $web->get('web_phone'),
                'address' => trim(preg_replace('/\s+/u', ' ', str_replace(["\r\n", "\n", "\r"], ', ', (string) $web->get('web_address')))),
            ],
            'student' => [
                'name' => $student->name_bn ?: $student->name,
                'uid' => $student->student_uid,
                'class_name' => (string) ($student->schoolClass?->name ?? ''),
                'section_name' => (string) ($student->section?->name ?? ''),
                'roll_no' => $student->roll_no === null ? '' : (string) $student->roll_no,
                'session' => (string) ($student->academicSession?->name ?? ''),
                'blood_group' => (string) ($student->blood_group ?? ''),
                'photo_url' => $student->photoUrl(),
            ],
        ]);
    }
}
