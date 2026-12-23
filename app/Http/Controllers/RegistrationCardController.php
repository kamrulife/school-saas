<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\Subject;
use App\Services\QrSvg;
use App\Services\SiteSettings;
use App\Services\WebsiteSettings;
use App\Support\Lookups;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RegistrationCardController extends Controller
{
    public function index(Request $request): Response
    {
        $sessionId = (int) $request->query('session_id');
        $classId = (int) $request->query('class_id');
        $sectionId = (int) $request->query('section_id');

        $students = ($sessionId && $classId)
            ? Student::query()
                ->with('section:id,name')
                ->where('status', 'active')
                ->where('academic_session_id', $sessionId)
                ->where('school_class_id', $classId)
                ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
                ->orderBy('roll_no')
                ->orderBy('name')
                ->get(['id', 'name', 'student_uid', 'roll_no', 'section_id'])
                ->map(fn (Student $s) => [
                    'id' => $s->id,
                    'name' => $s->name,
                    'student_uid' => $s->student_uid,
                    'roll_no' => $s->roll_no,
                    'section_name' => $s->section?->name,
                ])->values()
            : collect();

        return Inertia::render('Admin/RegistrationCards/Index', [
            'filters' => [
                'session_id' => $sessionId ?: '',
                'class_id' => $classId ?: '',
                'section_id' => $sectionId ?: '',
            ],
            'students' => $students,
            'lookups' => Lookups::many(['sessions', 'classes', 'sections']),
        ]);
    }

    public function print(Request $request, QrSvg $qr): Response
    {
        $sessionId = (int) $request->query('session_id');
        $classId = (int) $request->query('class_id');
        $sectionId = (int) $request->query('section_id');
        $ids = collect(explode(',', (string) $request->query('ids', '')))
            ->map(fn ($id) => (int) trim($id))
            ->filter()
            ->values();

        $students = Student::query()
            ->with(['schoolClass:id,name', 'section:id,name', 'academicSession:id,name', 'group:id,name'])
            ->where('status', 'active')
            ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
            ->when($classId, fn ($q) => $q->where('school_class_id', $classId))
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
            ->when($ids->isNotEmpty(), fn ($q) => $q->whereIn('id', $ids))
            ->orderBy('roll_no')
            ->orderBy('name')
            ->limit(200)
            ->get();

        $settings = app(SiteSettings::class);
        $web = app(WebsiteSettings::class);
        $institute = trim((string) $web->schoolName());
        $address = trim(preg_replace('/\s+/u', ' ', str_replace(["\r\n", "\n", "\r"], ', ', (string) $web->get('web_address'))));
        $eiin = $this->digits((string) $web->get('web_eiin'));
        $collegeCode = $this->digits((string) $web->get('web_college_code'));
        $phone = trim((string) $web->get('web_phone'));
        $email = trim((string) $web->get('web_email'));
        $defaultThana = trim((string) $settings->get('reg_card_thana', ''));
        $defaultDistrict = trim((string) $settings->get('reg_card_district', ''));
        $inspector = trim((string) $settings->get('reg_card_inspector', ''));
        $sscBoard = trim((string) $settings->get('reg_card_ssc_board', ''));
        $logo = $settings->url($settings->get('certificate_logo'))
            ?: $settings->url($settings->get('header_logo'))
            ?: $settings->url($settings->get('logo_bn'))
            ?: $settings->url($settings->get('logo_en'))
            ?: $settings->url($settings->get('favicon'));
        $watermark = $settings->url($settings->get('marksheet_watermark'))
            ?: $settings->url($settings->get('admission_watermark'))
            ?: $logo;

        $subjectsByClass = [];

        $cards = $students->map(function (Student $student) use ($qr, $institute, $eiin, $defaultThana, $defaultDistrict, $sscBoard, &$subjectsByClass) {
            $classId = (int) $student->school_class_id;
            if (! array_key_exists($classId, $subjectsByClass)) {
                $subjectsByClass[$classId] = $this->subjectLines($classId);
            }
            $lines = $subjectsByClass[$classId]['lines'];
            $half = (int) ceil(count($lines) / 2);
            $session = (string) ($student->academicSession?->name ?? '');
            $years = $this->years($session);
            $endYear = $years[1] ?? $years[0] ?? (int) date('Y');
            $startYear = $years[0] ?? $endYear;
            $uid = (string) ($student->student_uid ?: $student->id);
            $regNo = $uid;
            $className = (string) ($student->schoolClass?->name ?? '');
            $sscYear = trim((string) $student->previous_year);

            return [
                'serial' => substr((string) $startYear, -2).str_pad((string) $student->id, 8, '0', STR_PAD_LEFT),
                'registration_no' => $regNo,
                'session' => $session,
                'name' => $this->upper((string) $student->name),
                'father' => $this->upper((string) $student->father_name),
                'mother' => $this->upper((string) $student->mother_name),
                'gender' => $this->upper((string) $student->gender),
                'class_label' => $this->classLabel($className),
                'level' => $this->level($className),
                'roll' => $student->roll_no === null ? '' : (string) $student->roll_no,
                'group' => $this->upper((string) ($student->group?->name ?? '')),
                'section' => $this->upper((string) ($student->section?->name ?? '')),
                'photo_url' => $student->photoUrl(),
                'initial' => mb_strtoupper(mb_substr(trim((string) ($student->name ?: 'S')) ?: 'S', 0, 1)),
                'qr' => $qr->render($regNo.'|'.$student->name.'|'.$session, 180),
                'institute' => $institute,
                'eiin' => $eiin,
                'thana' => $this->upper((string) ($student->upazila ?: $defaultThana)),
                'district' => $this->upper((string) ($student->district ?: $defaultDistrict)),
                'ssc_roll' => trim((string) $student->previous_tc_no),
                'ssc_registration_no' => '',
                'ssc_year' => $sscYear,
                'ssc_board' => $sscYear !== '' ? $sscBoard : '',
                'subjects_left' => array_slice($lines, 0, $half),
                'subjects_right' => array_slice($lines, $half),
                'optional' => $subjectsByClass[$classId]['optional'],
                'valid_until' => (string) ($endYear + 4),
                'printed_on' => now()->format('d-m-Y'),
            ];
        })->values();

        return Inertia::render('Print/RegistrationCard', [
            'school' => [
                'name' => $institute,
                'address' => $address,
                'phone' => $phone,
                'email' => $email,
                'eiin' => $eiin,
                'college_code' => $collegeCode,
                'logo' => $logo,
                'watermark' => $watermark,
                'inspector' => $inspector !== '' ? $this->upper($inspector) : '',
            ],
            'cards' => $cards,
        ]);
    }

    /** @return array{lines: list<string>, optional: string} */
    private function subjectLines(int $classId): array
    {
        $subjects = Subject::query()
            ->when($classId, fn ($q) => $q->where(function ($inner) use ($classId) {
                $inner->where('school_class_id', $classId)->orWhereNull('school_class_id');
            }))
            ->orderBy('code')
            ->orderBy('name')
            ->get(['name', 'code']);

        $optional = '';
        $lines = [];
        foreach ($subjects as $subject) {
            $name = trim((string) $subject->name);
            if ($name === '') {
                continue;
            }
            if (preg_match('/optional/i', $name)) {
                $optional = $this->upper(trim((string) preg_replace('/\s*\(?optional\)?/i', '', $name)));
            }
            $code = trim((string) $subject->code);
            $label = $this->upper($name);
            $lines[] = $code !== '' ? $code.' - '.$label : $label;
        }

        return ['lines' => $lines, 'optional' => $optional];
    }

    private function classLabel(string $name): string
    {
        $n = mb_strtolower(trim($name));
        $pairs = [
            '/\b(12|xii)\b|twelve|দ্বাদশ/u' => 'XII (Twelve)',
            '/\b(11|xi)\b|eleven|একাদশ/u' => 'XI (Eleven)',
            '/\b(10)\b|\bx\b|ten|দশম/u' => 'X (Ten)',
            '/\b(9|ix)\b|nine|নবম/u' => 'IX (Nine)',
            '/\b(8|viii)\b|eight|অষ্টম/u' => 'VIII (Eight)',
            '/\b(7|vii)\b|seven|সপ্তম/u' => 'VII (Seven)',
            '/\b(6|vi)\b|six|ষষ্ঠ/u' => 'VI (Six)',
        ];
        foreach ($pairs as $pattern => $label) {
            if ($n !== '' && preg_match($pattern, $n)) {
                return $label;
            }
        }

        return $this->upper($name);
    }

    private function level(string $name): string
    {
        $n = mb_strtolower($name);
        if ($n !== '' && preg_match('/\b(11|12|xi|xii)\b|eleven|twelve|একাদশ|দ্বাদশ|higher|hsc|intermediate/u', $n)) {
            return 'HIGHER SECONDARY';
        }

        return 'SECONDARY';
    }

    /** @return list<int> */
    private function years(string $session): array
    {
        preg_match_all('/\d{4}/', $session, $found);

        return array_map('intval', $found[0] ?? []);
    }

    private function digits(string $value): string
    {
        $value = strtr($value, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);

        return preg_replace('/\D+/', '', $value) ?? '';
    }

    private function upper(string $value): string
    {
        $value = trim($value);

        return $value === '' ? '' : mb_strtoupper($value);
    }
}
