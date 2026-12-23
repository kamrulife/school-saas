<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Shift;
use App\Models\Student;
use Illuminate\Database\Seeder;

/** Ten demo students in every class of the current session. */
class DemoStudentsSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(BangladeshAcademicSeeder::class);

        $session = AcademicSession::where('is_current', true)->first()
            ?? AcademicSession::orderByDesc('name')->first();
        $morning = Shift::where('name', 'Morning')->first();
        $day = Shift::where('name', 'Day')->first();

        if (! $session) {
            return;
        }

        $boys = [
            ['Rafi Ahmed', 'রাফি আহমেদ', 'Karim Ahmed', 'করিম আহমেদ'],
            ['Nayeem Hasan', 'নাঈম হাসান', 'Abdul Hasan', 'আব্দুল হাসান'],
            ['Tanvir Islam', 'তানভীর ইসলাম', 'Nurul Islam', 'নুরুল ইসলাম'],
            ['Fahim Khan', 'ফাহিম খান', 'Jahangir Khan', 'জাহাঙ্গীর খান'],
            ['Mehedi Hasan', 'মেহেদী হাসান', 'Kamal Hasan', 'কামাল হাসান'],
            ['Arif Hossain', 'আরিফ হোসেন', 'Anwar Hossain', 'আনোয়ার হোসেন'],
            ['Sabbir Rahman', 'সাব্বির রহমান', 'Habib Rahman', 'হাবিব রহমান'],
            ['Farhan Kabir', 'ফারহান কবির', 'Shahid Kabir', 'শাহিদ কবির'],
            ['Adnan Chowdhury', 'আদনান চৌধুরী', 'Alam Chowdhury', 'আলম চৌধুরী'],
            ['Nabil Uddin', 'নাবিল উদ্দিন', 'Jalal Uddin', 'জালাল উদ্দিন'],
        ];

        $girls = [
            ['Nila Akter', 'নীলা আক্তার', 'Hasan Ali', 'হাসান আলী'],
            ['Fatema Khatun', 'ফাতেমা খাতুন', 'Abul Kalam', 'আবুল কালাম'],
            ['Ayesha Siddika', 'আয়েশা সিদ্দিকা', 'Mizanur Rahman', 'মিজানুর রহমান'],
            ['Sadia Islam', 'সাদিয়া ইসলাম', 'Rafiqul Islam', 'রফিকুল ইসলাম'],
            ['Jannat Ara', 'জান্নাত আরা', 'Shafiqul Islam', 'শফিকুল ইসলাম'],
            ['Sumaiya Akter', 'সুমাইয়া আক্তার', 'Delwar Hossain', 'দেলোয়ার হোসেন'],
            ['Anika Rahman', 'অনিকা রহমান', 'Azizur Rahman', 'আজিজুর রহমান'],
            ['Laboni Begum', 'লাবনী বেগম', 'Sattar Ali', 'সাত্তার আলী'],
            ['Farhana Yasmin', 'ফারহানা ইয়াসমিন', 'Mostafa Kamal', 'মোস্তফা কামাল'],
            ['Nafisa Khan', 'নাফিসা খান', 'Nasir Khan', 'নাসির খান'],
        ];

        $mothers = [
            ['Rina Ahmed', 'গৃহিণী'], ['Salma Begum', 'শিক্ষিকা'], ['Nasima Akter', 'গৃহিণী'],
            ['Rokeya Khatun', 'নার্স'], ['Shahnaz Parvin', 'গৃহিণী'], ['Morsheda Begum', 'দর্জি'],
            ['Khadija Akter', 'গৃহিণী'], ['Jahanara Begum', 'শিক্ষিকা'], ['Taslima Akter', 'গৃহিণী'],
            ['Mahmuda Khatun', 'গৃহিণী'],
        ];

        $jobs = ['কৃষক', 'ব্যবসায়ী', 'শিক্ষক', 'ড্রাইভার', 'দোকানদার', 'প্রকৌশলী', 'ব্যাংকার', 'দর্জি', 'ইমাম', 'সরকারি চাকরি'];
        $areas = ['ধানমন্ডি, ঢাকা', 'মিরপুর-১০, ঢাকা', 'উত্তরা, ঢাকা', 'মোহাম্মদপুর, ঢাকা', 'মতিঝিল, ঢাকা', 'বনানী, ঢাকা', 'যাত্রাবাড়ী, ঢাকা', 'মোহাখালী, ঢাকা', 'বাড্ডা, ঢাকা', 'গাজীপুর'];
        $bloods = ['A+', 'B+', 'O+', 'AB+', 'A-', 'O+', 'B+', 'A+', 'O-', 'B-'];
        $religions = ['Islam', 'Islam', 'Islam', 'Islam', 'Islam', 'Islam', 'Islam', 'Hindu', 'Islam', 'Islam'];

        foreach (SchoolClass::orderBy('position')->get() as $class) {
            $sections = Section::where('school_class_id', $class->id)->orderBy('name')->get();
            $sectionA = $sections->firstWhere('name', 'A') ?? $sections->first();
            $sectionB = $sections->firstWhere('name', 'B') ?? $sectionA;
            $birthYear = $this->birthYear($class->name);

            for ($roll = 1; $roll <= 10; $roll++) {
                $girl = $roll % 2 === 0;
                $person = $girl ? $girls[($roll - 1) % 10] : $boys[($roll - 1) % 10];
                $mother = $mothers[($roll - 1) % 10];
                $section = $roll <= 5 ? $sectionA : $sectionB;
                $shift = $roll <= 5 ? $morning : $day;
                $phone = '0171'.str_pad((string) ($class->id * 100 + $roll), 7, '0', STR_PAD_LEFT);
                $motherPhone = '0181'.str_pad((string) ($class->id * 100 + $roll), 7, '0', STR_PAD_LEFT);

                Student::firstOrCreate(
                    [
                        'academic_session_id' => $session->id,
                        'school_class_id' => $class->id,
                        'roll_no' => $roll,
                    ],
                    [
                        'name' => $person[0],
                        'name_bn' => $person[1],
                        'gender' => $girl ? 'female' : 'male',
                        'date_of_birth' => sprintf('%d-%02d-%02d', $birthYear, (($roll * 3) % 12) + 1, (($roll * 5) % 27) + 1),
                        'blood_group' => $bloods[$roll - 1],
                        'religion' => $religions[$roll - 1],
                        'father_name' => $person[2],
                        'father_phone' => $phone,
                        'father_occupation' => $jobs[$roll - 1],
                        'father_nid' => str_pad((string) (1990000000 + $class->id * 100 + $roll), 10, '0', STR_PAD_LEFT),
                        'mother_name' => $mother[0],
                        'mother_phone' => $motherPhone,
                        'mother_occupation' => $mother[1],
                        'emergency_name' => $person[2],
                        'emergency_relation' => 'Father',
                        'emergency_phone' => $phone,
                        'present_address' => $areas[$roll - 1],
                        'permanent_address' => $areas[$roll - 1],
                        'section_id' => $section?->id,
                        'shift_id' => $shift?->id,
                        'admitted_on' => $session->starts_on?->toDateString() ?? '2026-01-01',
                        'status' => 'active',
                        'previous_school' => $class->position > 3 ? 'Local Primary School' : null,
                    ],
                );
            }
        }

    }

    private function birthYear(string $class): int
    {
        $ages = [
            'Play' => 4, 'Nursery' => 5, 'KG' => 6,
            'Class 1' => 7, 'Class 2' => 8, 'Class 3' => 9, 'Class 4' => 10, 'Class 5' => 11,
            'Class 6' => 12, 'Class 7' => 13, 'Class 8' => 14,
            'Class 9' => 15, 'Class 10' => 16,
            'Class 11' => 17, 'Class 12' => 18,
        ];

        return 2026 - ($ages[$class] ?? 10);
    }
}
