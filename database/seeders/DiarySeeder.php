<?php

namespace Database\Seeders;

use App\Models\Diary;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DiarySeeder extends Seeder
{
    public function run(): void
    {
        $createdBy = User::query()->where('role', User::ROLE_ADMIN)->value('id')
            ?? User::query()->where('role', User::ROLE_TEACHER)->value('id');

        $templates = [
            [
                'title' => 'আজকের পড়ালেখা',
                'body' => "১. ক্লাসে পঠিত পাঠ পুনরায় পড়ুন।\n২. খাতায় গুরুত্বপূর্ণ শব্দ ও অর্থ লিখুন।\n৩. বাড়ির কাজ নির্ধারিত সময়ে জমা দিন।",
                'days_ago' => 0,
            ],
            [
                'title' => 'বাংলা ক্লাস নোট',
                'body' => "আজকের পাঠ: গল্প / কবিতা আলোচনা।\nবাড়িতে পাঠটি দুইবার পড়ে সংক্ষিপ্ত সারাংশ লিখে আনবে।",
                'days_ago' => 1,
            ],
            [
                'title' => 'গণিত অনুশীলন',
                'body' => "ক্লাসে দেওয়া উদাহরণগুলো আবার সমাধান করুন।\nঅনুশীলনী থেকে ৫টি সমস্যা খাতায় করে আনবে।",
                'days_ago' => 2,
            ],
            [
                'title' => 'ইংরেজি হোমওয়ার্ক রিমাইন্ডার',
                'body' => "Learn spelling of today’s new words.\nWrite one paragraph (5–6 sentences) about your school.",
                'days_ago' => 3,
            ],
            [
                'title' => 'বিজ্ঞান প্রজেক্ট নোট',
                'body' => "আজকের বিষয়: পরিবেশ ও আমাদের করণীয়।\nবাড়িতে একটি ছোট পোস্টার তৈরি করে আগামী ক্লাসে জমা দিন।",
                'days_ago' => 4,
            ],
            [
                'title' => 'সাপ্তাহিক পুনরালোচনা',
                'body' => "এই সপ্তাহের সব বিষয়ের নোট একবার দেখে নিন।\nপরীক্ষার প্রস্তুতির জন্য দুর্বল অধ্যায় চিহ্নিত করুন।",
                'days_ago' => 5,
            ],
        ];

        foreach (SchoolClass::query()->orderBy('position')->get(['id', 'name']) as $class) {
            $sectionId = Section::query()
                ->where('school_class_id', $class->id)
                ->orderBy('name')
                ->value('id');

            foreach ($templates as $i => $tpl) {
                // First 4 for whole class; last 2 for first section when available.
                $forSection = $i >= 4 && $sectionId ? $sectionId : null;

                Diary::query()->updateOrCreate(
                    [
                        'school_class_id' => $class->id,
                        'section_id' => $forSection,
                        'title' => $class->name.' · '.$tpl['title'],
                        'entry_date' => Carbon::today()->subDays($tpl['days_ago'])->toDateString(),
                    ],
                    [
                        'body' => $tpl['body'],
                        'created_by' => $createdBy,
                    ],
                );
            }
        }
    }
}
