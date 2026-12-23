<?php

namespace Database\Seeders;

use App\Models\Homework;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class AssignmentSeeder extends Seeder
{
    public function run(): void
    {
        $createdBy = User::query()->where('role', User::ROLE_ADMIN)->value('id')
            ?? User::query()->where('role', User::ROLE_TEACHER)->value('id');

        $templates = [
            ['Bangla', 'বাংলা হোমওয়ার্ক', 'আজকের পাঠ থেকে সংক্ষিপ্ত প্রশ্নোত্তর খাতায় লিখে জমা দিন।', 3],
            ['English', 'English assignment', 'Write 10 new words with meaning and make one sentence each.', 4],
            ['Mathematics', 'গণিত অনুশীলনী', 'ক্লাসে দেওয়া সমস্যাগুলো খাতায় সমাধান করে আনুন।', 2],
            ['Religion', 'ধর্মীয় শিক্ষা', 'আজকের আলোচনা থেকে ৫টি গুরুত্বপূর্ণ পয়েন্ট লিখুন।', 5],
            ['Science', 'বিজ্ঞান ওয়ার্ক', 'পাঠ্য বিষয়ের উপর সংক্ষিপ্ত নোট তৈরি করুন।', 6],
            ['Physical Education', 'শারীরিক শিক্ষা', 'দৈনিক ব্যায়ামের তালিকা তৈরি করে জমা দিন।', 7],
            ['Arts and Crafts', 'চিত্রকলা অ্যাসাইনমেন্ট', 'একটি রঙিন ছবি এঁকে ক্লাসে জমা দিন।', 8],
            ['ICT', 'ICT অ্যাসাইনমেন্ট', 'কম্পিউটারের মৌলিক অংশগুলোর নাম লিখে জমা দিন।', 5],
        ];

        foreach (SchoolClass::query()->orderBy('position')->get(['id', 'name']) as $class) {
            $added = 0;
            foreach ($templates as $i => [$subjectName, $title, $description, $dueInDays]) {
                $subject = Subject::query()
                    ->where('name', $subjectName)
                    ->where(fn ($q) => $q->where('school_class_id', $class->id)->orWhereNull('school_class_id'))
                    ->orderByRaw('CASE WHEN school_class_id IS NULL THEN 1 ELSE 0 END')
                    ->first();

                if (! $subject) {
                    continue;
                }

                Homework::query()->updateOrCreate(
                    [
                        'school_class_id' => $class->id,
                        'subject_id' => $subject->id,
                        'title' => $class->name.' · '.$title,
                    ],
                    [
                        'section_id' => null,
                        'description' => $description,
                        'due_on' => Carbon::today()->addDays($dueInDays + ($i % 3))->toDateString(),
                        'created_by' => $createdBy,
                    ],
                );

                $added++;
                if ($added >= 4) {
                    break;
                }
            }
        }
    }
}
