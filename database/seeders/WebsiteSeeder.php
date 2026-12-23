<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\Employee;
use App\Models\Exam;
use App\Models\Holiday;
use App\Models\Notice;
use App\Models\Routine;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TransportRoute;
use App\Models\WebAlbum;
use App\Models\WebDownload;
use App\Models\WebBoardResult;
use App\Models\WebEvent;
use App\Models\WebLink;
use App\Models\WebMenu;
use App\Models\WebMessage;
use App\Models\WebPage;
use App\Models\WebPerson;
use App\Models\WebSlider;
use App\Models\WebVideo;
use App\Services\SiteSettings;
use Illuminate\Database\Seeder;

/**
 * Demo content taken from the HTML design. Each table is only filled while it is still empty,
 * so running it again never overwrites what the admin has changed.
 */
class WebsiteSeeder extends Seeder
{
    private const IMG = '/site/images/uploads/';

    private const LOGIN_MENU = [['শিক্ষার্থী লগইন', '/student-login'], ['অভিভাবক লগইন', '/student-login'], ['শিক্ষক লগইন', '/admin']];

    private const TEXT = '<p>শিক্ষাই আলো। কেবলমাত্র শিক্ষাই অজ্ঞতার অন্ধকারকে দুর করে। সত্যিকার শিক্ষা শুধুমাত্র ডিগ্রি অর্জনের মধ্যে সীমাবদ্ধ নয় বরং তার চেয়েও বেশি কিছু। শিক্ষার উদ্দেশ্য হল ব্যক্তিকে আলোকিত করা এবং ব্যক্তির সক্ষমতা বৃদ্ধি করা। ইহা শিশুর সুপ্ত প্রতিভাকে জাগ্রত করে। একজন ব্যক্তি শিক্ষার সাহায্যে অস্তিত্ব রক্ষার লড়াইয়ে জয়ী হয়।</p>'
        .'<p>শিক্ষা ভালোর দিকে মানবিক উন্নয়নের জন্য অনুঘটক হিসেবে কাজ করে। আধুনিক যুগ হল বিজ্ঞান ও প্রযুক্তির যুগ। বিশ্বায়নের প্রেক্ষাপটে তথ্য প্রযুক্তি দ্রুত প্রসার লাভ করছে এবং সাধারন মানুষ তা ব্যবহার করছে। আমাদের প্রতিষ্ঠানকে একটি সর্বাধুনিক বিশ্বমানের শিক্ষা প্রতিষ্ঠানে পরিণত করার লক্ষ্যকে সামনে রেখে এখানে চালু করা হয়েছে ডিজিটাল শিক্ষা পদ্ধতি।</p>';

    public function run(): void
    {
        $pages = $this->pages();
        $messages = $this->messages();
        $this->menu($pages, $messages);
        $this->ensureHomeMenu();
        $this->pruneResultsMenu();
        $this->videoGalleryMenu();
        $this->coursesMenu();
        $this->loginMenu();
        $this->cornerLinks($pages);
        $this->footerMenus($pages);
        $this->sliders();
        $this->events();
        $this->people();
        $this->links();
        $this->boardResults();
        $this->gallery();
        $this->teachers();
        $this->teacherPhones();
        $this->peoplePhotos();
        $this->officeStaff();
        $this->notices();
        $this->routines();
        $this->holidays();
        $this->transportRoutes();
        $this->coursePrices();
        $this->studentPhotos();
        $this->scholars();
        $this->cabinet();
        $this->schoolExams();

        $settings = app(SiteSettings::class);
        if (blank($settings->get('web_school_name'))) {
            $settings->set(['web_school_name' => 'পৌর মাধ্যমিক বিদ্যালয়']);
        }
        $footerDefaults = [
            'web_address' => "হাউজঃ পৌর ভবন সংলগ্ন, পৌরসভা রোড,\nথানা ও জেলা সদর, বাংলাদেশ",
            'web_college_code' => 'কলেজ কোড: ৭২৫৮',
            'web_eiin' => 'ইআইআইএন নং: ১১৮৪৯২',
        ];
        foreach ($footerDefaults as $key => $value) {
            if (blank($settings->get($key))) {
                $settings->set([$key => $value]);
            }
        }
    }

    private function teachers(): void
    {
        if (Employee::exists()) {
            return;
        }

        $teachers = [
            ['শাহিদুল ইসলাম', 'বিভাগীয় প্রধান (ইলেকট্রিক্যাল)', '2025/09/68b7b99b0545e.png'],
            ['হাবিবুর রহমান মিরাজ', 'ইন্সট্রাকটর (সিভিল)', '2025/09/68b7bc7d20760.png'],
            ['তানজিলা আক্তার জাফরিন', 'ইন্সট্রাকটর (সিভিল)', '2025/09/68b7bbcc8b718.png'],
            ['আনসার উদ্দিন', 'বিভাগীয় প্রধান (ইলেকট্রিক্যাল)', '2025/09/68b7bb2a54ecc.png'],
            ['মোঃ আব্দুল করিম', 'Science', '2025/05/1704329936-ht.jpg'],
        ];
        foreach ($teachers as $i => [$name, $designation, $photo]) {
            Employee::create([
                'name' => $name, 'designation' => $designation, 'photo' => self::IMG.$photo,
                'phone' => '017'.str_pad((string) (10000000 + $i * 111111), 8, '0', STR_PAD_LEFT),
                'status' => 'active', 'web_group' => 'teacher', 'web_position' => $i + 1,
            ]);
        }
    }

    /** Demo mobile numbers for teachers that have none yet. */
    private function teacherPhones(): void
    {
        Employee::where('web_group', 'teacher')->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('phone')->orWhere('phone', ''))
            ->orderBy('web_position')->orderBy('id')
            ->get()->each(function (Employee $t, int $i) {
                $t->update(['phone' => '017'.str_pad((string) (75457008 + $i), 8, '0', STR_PAD_LEFT)]);
            });
    }

    /** Adult portrait paths used for committees / staff (no children). */
    private function adultPhotos(): array
    {
        return [
            self::IMG.'2025/10/people/person-m1.jpg',
            self::IMG.'2025/10/people/person-w1.jpg',
            self::IMG.'2025/10/people/person-m2.jpg',
            self::IMG.'2025/10/people/person-w2.jpg',
            self::IMG.'2025/10/people/person-m3.jpg',
            self::IMG.'2025/10/people/person-w3.jpg',
            self::IMG.'2025/10/people/ht.jpg',
            self::IMG.'2025/10/people/sp.jpg',
            self::IMG.'2025/10/people/principal.png',
            self::IMG.'2025/09/68b7b99b0545e.png',
            self::IMG.'2025/09/68b7bb2a54ecc.png',
            self::IMG.'2025/09/68b7bbcc8b718.png',
            self::IMG.'2025/09/68b7bc7d20760.png',
        ];
    }

    /** Attach adult photos/phones and top up each committee list. */
    private function peoplePhotos(): void
    {
        $photos = $this->adultPhotos();
        $extras = [
            'governing' => [
                ['মোঃ নজরুল ইসলাম', 'অভিভাবক প্রতিনিধি', 'সদস্য'],
                ['রাশিদা বেগম', 'অভিভাবক প্রতিনিধি', 'সদস্য'],
                ['করিম উদ্দিন', 'ডোনার সদস্য', 'সদস্য'],
                ['নাজমা আক্তার', 'মহিলা সদস্য', 'সদস্য'],
            ],
            'management' => [
                ['মোঃ হাবিবুর রহমান', 'সহ-সভাপতি', 'সহ-সভাপতি'],
                ['ফাতেমা খাতুন', 'শিক্ষক প্রতিনিধি', 'সদস্য'],
                ['আবুল কাশেম', 'অভিভাবক প্রতিনিধি', 'সদস্য'],
            ],
            'former_headmaster' => [
                ['মোঃ সিরাজুল ইসলাম', null, 'প্রধান শিক্ষক', '২০০৫ - ২০১২'],
                ['আনোয়ার হোসেন', null, 'প্রধান শিক্ষক', '২০১২ - ২০১৮'],
            ],
            'former_president' => [
                ['আলহাজ্ব আবদুল মান্নান', null, 'সভাপতি', '২০১৫ - ২০২০'],
                ['মোঃ শামসুল হক', null, 'সভাপতি', '২০২০ - ২০২৩'],
            ],
            'donor' => [
                ['জনাব আব্দুল লতিফ', 'নগদ দাতা', 'দাতা'],
                ['বেগম রোকেয়া আক্তার', 'আসবাবপত্র দাতা', 'দাতা'],
            ],
            'harassment' => [
                ['জনাব মোঃ কামরুল হাসান', 'সহকারী শিক্ষক', 'সদস্য'],
                ['জনাবা নাসরিন সুলতানা', 'সহকারী শিক্ষক', 'সদস্য'],
            ],
        ];

        foreach ($extras as $group => $rows) {
            if (WebPerson::where('group', $group)->count() >= count($rows) + 1) {
                continue;
            }
            $pos = (int) WebPerson::where('group', $group)->max('position');
            foreach ($rows as $r) {
                if (WebPerson::where('group', $group)->where('name', $r[0])->exists()) {
                    continue;
                }
                $pos++;
                WebPerson::create([
                    'group' => $group,
                    'name' => $r[0],
                    'category' => $r[1],
                    'designation' => $r[2],
                    'period' => $r[3] ?? null,
                    'position' => $pos,
                ]);
            }
        }

        WebPerson::whereNotIn('group', ['cabinet', 'scholar'])->orderBy('id')->get()
            ->each(function (WebPerson $p, int $i) use ($photos) {
                $p->update([
                    'photo' => $p->photo ?: $photos[$i % count($photos)],
                    'phone' => $p->phone ?: '018'.str_pad((string) (17000000 + $i), 8, '0', STR_PAD_LEFT),
                ]);
            });
    }

    /** Demo public notices for the website board (with sample PDF attachments). */
    private function notices(): void
    {
        if (! Notice::exists()) {
            $rows = [
                ['বার্ষিক পরীক্ষার রুটিন প্রকাশ', 'একাডেমিক', '2026-10-10', true],
                ['অভিভাবক সভার নোটিশ', 'সাধারণ', '2026-10-08', true],
                ['ভর্তি ফরম সংগ্রহের তারিখ', 'ভর্তি', '2026-10-05', false],
                ['ছুটির ঘোষণা — দুর্গাপূজা', 'ছুটি', '2026-10-01', false],
                ['ক্রীড়া প্রতিযোগিতায় অংশগ্রহণ', 'ক্রীড়া', '2026-09-25', false],
                ['লাইব্রেরি বই ফেরত দেওয়ার নির্দেশনা', 'সাধারণ', '2026-09-20', false],
                ['মধ্যবর্তী পরীক্ষার সিলেবাস', 'একাডেমিক', '2026-09-15', false],
                ['স্কুল ইউনিফর্ম সংক্রান্ত নির্দেশনা', 'সাধারণ', '2026-09-10', false],
                ['বিজ্ঞান মেলার নিবন্ধন', 'একাডেমিক', '2026-09-05', false],
                ['নতুন শিক্ষাবর্ষের ক্লাস শুরু', 'একাডেমিক', '2026-08-28', false],
            ];
            foreach ($rows as [$title, $category, $date, $pinned]) {
                Notice::create([
                    'title' => $title,
                    'body' => strip_tags(self::TEXT)."\n\n".$title,
                    'audience' => 'all',
                    'published_on' => $date,
                    'is_pinned' => $pinned,
                    'is_public' => true,
                    'category' => $category,
                ]);
            }
        }

        $this->noticePdfs();
    }

    /** Create small sample PDFs and attach them to notices that have none. */
    private function noticePdfs(): void
    {
        $dir = public_path('uploads/website/notices');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        Notice::where('is_public', true)
            ->where(fn ($q) => $q->whereNull('attachment')->orWhere('attachment', ''))
            ->orderBy('id')
            ->get()
            ->each(function (Notice $notice, int $i) use ($dir) {
                $name = 'notice-'.($i + 1).'.pdf';
                $path = $dir.DIRECTORY_SEPARATOR.$name;
                if (! is_file($path)) {
                    file_put_contents($path, $this->samplePdf('Notice: '.$notice->title));
                }
                $notice->update(['attachment' => 'notices/'.$name]);
            });
    }

    /** Minimal one-page PDF (no external library). */
    private function samplePdf(string $text): string
    {
        $text = preg_replace('/[^\x20-\x7E]/', ' ', $text) ?: 'School Notice';
        $text = substr($text, 0, 80);
        $stream = "BT /F1 14 Tf 50 750 Td (".str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text).") Tj ET";
        $objects = [];
        $objects[] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
        $objects[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>';
        $objects[] = '<< /Length '.strlen($stream)." >>\nstream\n".$stream."\nendstream";
        $objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $i => $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n".$obj."\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= 'xref\n0 '.(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= 'trailer << /Size '.(count($objects) + 1).' /Root 1 0 R >>\n';
        $pdf .= "startxref\n".$xref."\n%%EOF";

        return $pdf;
    }

    /** Demo school holiday calendar for the current year. */
    private function holidays(): void
    {
        if (Holiday::exists()) {
            return;
        }

        $year = (int) now()->year;
        $ranges = [
            ['শহীদ দিবস ও আন্তর্জাতিক মাতৃভাষা দিবস', "$year-02-21", "$year-02-21"],
            ['স্বাধীনতা দিবস', "$year-03-26", "$year-03-26"],
            ['শবে বরাত', "$year-03-14", "$year-03-14"],
            ['পহেলা বৈশাখ', "$year-04-14", "$year-04-14"],
            ['মে দিবস', "$year-05-01", "$year-05-01"],
            ['ঈদুল ফিতর', "$year-03-20", "$year-03-22"],
            ['বুদ্ধ পূর্ণিমা', "$year-05-31", "$year-05-31"],
            ['ঈদুল আজহা', "$year-05-27", "$year-05-29"],
            ['আশুরা', "$year-06-26", "$year-06-26"],
            ['জাতীয় শোক দিবস', "$year-08-15", "$year-08-15"],
            ['জন্মাষ্টমী', "$year-09-04", "$year-09-04"],
            ['ঈদে মিলাদুন্নবী (সা.)', "$year-09-05", "$year-09-05"],
            ['দুর্গাপূজা', "$year-10-17", "$year-10-21"],
            ['বিজয় দিবস', "$year-12-16", "$year-12-16"],
            ['বড়দিন', "$year-12-25", "$year-12-25"],
            ['শীতকালীন ছুটি', "$year-12-26", "$year-12-31"],
        ];

        foreach ($ranges as [$title, $from, $to]) {
            $start = \Illuminate\Support\Carbon::parse($from);
            $end = \Illuminate\Support\Carbon::parse($to);
            for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
                Holiday::create([
                    'title' => $title,
                    'date' => $d->toDateString(),
                    'note' => 'ডেমো ছুটির তালিকা',
                ]);
            }
        }
    }

    /** Demo published school exams for the public results page. */
    private function schoolExams(): void
    {
        if (Exam::where('is_public', true)->where('is_published', true)->exists()) {
            return;
        }

        $session = AcademicSession::orderByDesc('id')->first();
        $classes = SchoolClass::orderBy('position')->get(['id', 'name']);
        if (! $session || $classes->isEmpty()) {
            return;
        }

        $names = ['অর্ধবার্ষিক পরীক্ষা', 'বার্ষিক পরীক্ষা', 'প্রথম সাময়িক পরীক্ষা', 'মডেল টেস্ট'];
        $i = 0;
        foreach ($classes->take(8) as $class) {
            foreach (array_slice($names, 0, 2) as $name) {
                Exam::create([
                    'name' => $name,
                    'academic_session_id' => $session->id,
                    'school_class_id' => $class->id,
                    'starts_on' => now()->subMonths(2)->toDateString(),
                    'ends_on' => now()->subMonths(1)->toDateString(),
                    'full_marks' => 100,
                    'pass_marks' => 33,
                    'is_published' => true,
                    'is_public' => true,
                    'is_model_test' => str_contains($name, 'মডেল'),
                    'published_at' => now()->subDays(10 + $i),
                ]);
                $i++;
            }
        }
    }

    /** Demo student cabinet members. */
    private function cabinet(): void
    {
        $photos = [
            '/uploads/students/stu-g1.jpg',
            '/uploads/students/stu-g2.jpg',
            '/uploads/students/stu-b1.jpg',
            '/uploads/students/stu-b2.jpg',
            '/uploads/students/stu-g3.jpg',
            '/uploads/students/stu-b3.jpg',
            self::IMG.'2025/10/people/person-w1.jpg',
            self::IMG.'2025/10/people/person-m1.jpg',
            self::IMG.'2025/10/people/person-w2.jpg',
            self::IMG.'2025/10/people/person-m2.jpg',
        ];

        $rows = [
            ['সুরাইয়া জাহান আইমুন', '4', 'দশম শ্রেণী', 'সভাপতি', 'ছাত্র পরিষদের সভাপতি হিসেবে সকল কার্যক্রম সমন্বয় করেন।'],
            ['রাফিদ হাসান', '2', 'দশম শ্রেণী', 'সাধারণ সম্পাদক', 'সভা ও অনুষ্ঠানের সাংগঠনিক দায়িত্ব পালন করেন।'],
            ['সারিয়া জাহান', '8', 'দশম শ্রেণী', 'সহ-সভাপতি', null],
            ['তানভীর আহমেদ', '11', 'নবম শ্রেণী', 'সহ-সাধারণ সম্পাদক', null],
            ['নুসরাত জাহান', '5', 'দশম শ্রেণী', 'কোষাধ্যক্ষ', null],
            ['মেহজাবিন আক্তার', '7', 'নবম শ্রেণী', 'সাংস্কৃতিক সম্পাদক', null],
            ['সাদমান সাকিব', '15', 'অষ্টম শ্রেণী', 'ক্রীড়া সম্পাদক', null],
            ['ফারিয়া ইসলাম', '3', 'নবম শ্রেণী', 'সমাজসেবা সম্পাদক', null],
            ['ইমরান হোসেন', '19', 'অষ্টম শ্রেণী', 'বিজ্ঞান সম্পাদক', null],
            ['লামিয়া খান', '12', 'সপ্তম শ্রেণী', 'সদস্য', null],
        ];

        foreach ($rows as $i => [$name, $roll, $class, $designation, $note]) {
            $existing = WebPerson::where('group', 'cabinet')->where('name', $name)->first();
            if ($existing) {
                $existing->update([
                    'roll' => $existing->roll ?: $roll,
                    'class_name' => $existing->class_name ?: $class,
                    'designation' => $existing->designation ?: $designation,
                    'note' => $existing->note ?: $note,
                    'photo' => $existing->photo ?: $photos[$i % count($photos)],
                    'position' => $i + 1,
                ]);
                continue;
            }

            WebPerson::create([
                'group' => 'cabinet',
                'name' => $name,
                'roll' => $roll,
                'class_name' => $class,
                'designation' => $designation,
                'note' => $note,
                'photo' => $photos[$i % count($photos)],
                'position' => $i + 1,
            ]);
        }
    }

    /** Demo successful / merit students for the scholars page. */
    private function scholars(): void
    {
        $photos = [
            self::IMG.'2025/10/people/person-m3.jpg',
            self::IMG.'2025/10/people/person-w1.jpg',
            self::IMG.'2025/10/people/person-m1.jpg',
            self::IMG.'2025/10/people/person-w2.jpg',
            self::IMG.'2025/10/people/person-m2.jpg',
            self::IMG.'2025/10/people/person-w3.jpg',
            '/uploads/students/stu-b2.jpg',
            '/uploads/students/stu-g2.jpg',
        ];

        $rows = [
            ['আরিফ হোসেন', 'এস.এস.সি', '২০২৫', 'জিপিএ ৫.০০', 'বিজ্ঞান বিভাগ থেকে জিপিএ ৫.০০ পেয়ে উত্তীর্ণ।'],
            ['সুমাইয়া আক্তার', 'এস.এস.সি', '২০২৫', 'জিপিএ ৫.০০', 'মানবিক বিভাগে স্বর্ণপদকপ্রাপ্ত।'],
            ['তানভীর ইসলাম', 'এস.এস.সি', '২০২৪', 'জিপিএ ৪.৮৯', 'বোর্ডে কৃতিত্বের সাথে উত্তীর্ণ।'],
            ['ফাতেমা খাতুন', 'জে.এস.সি', '২০২৪', 'জিপিএ ৫.০০', 'জেলা পর্যায়ে মেধাবৃত্তিপ্রাপ্ত।'],
            ['মেহেদী হাসান', 'এস.এস.সি', '২০২৩', 'জিপিএ ৫.০০', 'বিজ্ঞান বিভাগে প্রথম স্থান অধিকারী।'],
            ['সাদিয়া ইসলাম', 'এস.এস.সি', '২০২৩', 'জিপিএ ৪.৯৪', 'জাতীয় শিক্ষা সপ্তাহে পুরস্কৃত।'],
            ['নাজমুল হাসান', 'জে.এস.সি', '২০২৩', 'জিপিএ ৫.০০', 'উপজেলা পর্যায়ে মেধা তালিকায় স্থান।'],
            ['লাবনী বেগম', 'এস.এস.সি', '২০২২', 'জিপিএ ৫.০০', 'বাণিজ্য বিভাগে কৃতিত্বপূর্ণ ফলাফল।'],
        ];

        // Fix incomplete first scholar if present.
        $first = WebPerson::where('group', 'scholar')->where('name', 'আরিফ হোসেন')->first();
        if ($first && (blank($first->category) || blank($first->photo))) {
            $first->update([
                'category' => 'এস.এস.সি',
                'period' => '২০২৫',
                'designation' => 'জিপিএ ৫.০০',
                'note' => 'বিজ্ঞান বিভাগ থেকে জিপিএ ৫.০০ পেয়ে উত্তীর্ণ।',
                'photo' => $photos[0],
                'position' => 1,
            ]);
        }

        if (WebPerson::where('group', 'scholar')->count() >= count($rows)) {
            return;
        }

        $pos = (int) WebPerson::where('group', 'scholar')->max('position');
        foreach ($rows as $i => [$name, $exam, $year, $result, $note]) {
            if (WebPerson::where('group', 'scholar')->where('name', $name)->exists()) {
                continue;
            }
            $pos++;
            WebPerson::create([
                'group' => 'scholar',
                'name' => $name,
                'category' => $exam,
                'period' => $year,
                'designation' => $result,
                'note' => $note,
                'photo' => $photos[$i % count($photos)],
                'position' => $pos,
            ]);
        }
    }

    /** Assign varied demo portraits to students that have no photo yet. */
    private function studentPhotos(): void
    {
        $boys = ['stu-b1.jpg', 'stu-b2.jpg', 'stu-b3.jpg'];
        $girls = ['stu-g1.jpg', 'stu-g2.jpg', 'stu-g3.jpg'];
        $dir = public_path('uploads/students');
        if (! is_dir($dir)) {
            return;
        }

        $bi = 0;
        $gi = 0;
        Student::where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('photo')->orWhere('photo', '')
                    ->orWhere('photo', 'like', 'student-%'); // replace old demo uploads
            })
            ->orderBy('id')
            ->get(['id', 'gender'])
            ->each(function (Student $s) use ($boys, $girls, &$bi, &$gi) {
                $file = $s->gender === 'female'
                    ? $girls[$gi++ % count($girls)]
                    : $boys[$bi++ % count($boys)];
                $s->update(['photo' => $file]);
            });
    }

    /** Demo school bus routes. */
    private function transportRoutes(): void
    {
        if (TransportRoute::exists()) {
            return;
        }

        $routes = [
            ['নগর বাস রুট-১ (সদর → স্কুল)', 'ঢাকা মেট্রো-গ ১১-২২৩৩', 'মোঃ রফিকুল ইসলাম', '01711001122', 800],
            ['নগর বাস রুট-২ (স্টেশন → স্কুল)', 'ঢাকা মেট্রো-গ ২২-৩৩৪৪', 'আব্দুল করিম', '01722002233', 700],
            ['গ্রামীণ রুট (পূর্ব পাড়া)', 'ঢাকা মেট্রো-গ ৩৩-৪৪৫৫', 'জাহাঙ্গীর আলম', '01833003344', 900],
            ['গ্রামীণ রুট (পশ্চিম পাড়া)', 'ঢাকা মেট্রো-গ ৪৪-৫৫৬৬', 'সালমা বেগম', '01944004455', 850],
            ['শহর কভারেজ (সকাল-বিকাল)', 'ঢাকা মেট্রো-গ ৫৫-৬৬৭৭', 'কামরুল হাসান', '01655005566', 1000],
        ];
        foreach ($routes as [$name, $vehicle, $driver, $phone, $fare]) {
            TransportRoute::create([
                'name' => $name,
                'vehicle_no' => $vehicle,
                'driver_name' => $driver,
                'driver_phone' => $phone,
                'fare' => $fare,
            ]);
        }
    }

    /** Backfill course prices/images and add a couple more demo courses. */
    private function coursePrices(): void
    {
        $prices = [
            'কম্পিউটার অপারেশন' => ['৳ ৫,০০০', '2025/06/2.jpg'],
            'গ্রাফিক্স ডিজাইন' => ['৳ ৮,০০০', '2025/06/3.jpg'],
            'ইলেকট্রিক্যাল ওয়্যারিং' => ['৳ ৬,০০০', '2025/06/4.jpg'],
            'স্পোকেন ইংলিশ' => ['৳ ৪,০০০', '2025/06/7.jpg'],
        ];
        foreach ($prices as $title => [$price, $img]) {
            WebPage::where('type', 'course')->where('title', $title)->where(function ($q) {
                $q->whereNull('price')->orWhere('price', '');
            })->update(['price' => $price, 'image' => self::IMG.$img]);
        }

        $extras = [
            ['ওয়েব ডিজাইন', '2025/06/8.jpg', '৳ ১০,০০০'],
            ['অটোক্যাড বেসিক', '2025/06/5.jpeg', '৳ ৭,৫০০'],
        ];
        $pos = (int) WebPage::where('type', 'course')->max('position');
        foreach ($extras as [$title, $img, $price]) {
            if (WebPage::where('type', 'course')->where('title', $title)->exists()) {
                continue;
            }
            $pos++;
            WebPage::create([
                'type' => 'course',
                'title' => $title,
                'image' => self::IMG.$img,
                'price' => $price,
                'body' => '<h3>'.$title.'</h3>'.self::TEXT,
                'position' => $pos,
                'is_active' => true,
            ]);
        }
    }

    /** Demo weekly class routines + a downloadable routine PDF. */
    private function routines(): void
    {
        if (! Routine::exists()) {
            $subjects = Subject::whereIn('name', ['Bangla', 'English', 'Mathematics', 'Religion', 'Physical Education', 'Arts and Crafts', 'Science', 'Social Science'])
                ->orderBy('id')->pluck('id', 'name');
            $teachers = Employee::where('web_group', 'teacher')->where('status', 'active')->orderBy('web_position')->pluck('id')->values();
            $slots = [
                ['09:00:00', '09:40:00'],
                ['09:45:00', '10:25:00'],
                ['10:30:00', '11:10:00'],
                ['11:30:00', '12:10:00'],
                ['12:15:00', '12:55:00'],
            ];
            $subjectCycle = ['Bangla', 'English', 'Mathematics', 'Religion', 'Science', 'Social Science', 'Physical Education', 'Arts and Crafts'];
            $weekDays = [6, 0, 1, 2, 3, 4]; // Sat–Thu

            foreach (SchoolClass::orderBy('position')->limit(4)->get(['id', 'name']) as $class) {
                $sectionId = Section::where('school_class_id', $class->id)->orderBy('id')->value('id');
                $n = 0;
                foreach ($weekDays as $day) {
                    foreach ($slots as $si => [$start, $end]) {
                        $subjectName = $subjectCycle[($n + $si) % count($subjectCycle)];
                        $subjectId = $subjects[$subjectName] ?? $subjects->first();
                        if (! $subjectId) {
                            continue;
                        }
                        Routine::create([
                            'school_class_id' => $class->id,
                            'section_id' => $sectionId,
                            'subject_id' => $subjectId,
                            'employee_id' => $teachers->isNotEmpty() ? $teachers[$n % $teachers->count()] : null,
                            'day' => $day,
                            'starts_at' => $start,
                            'ends_at' => $end,
                            'room' => 'R-'.(101 + ($class->id % 10) + $si),
                        ]);
                        $n++;
                    }
                }
            }
        }

        if (! WebDownload::where('category', 'like', '%রুটিন%')->exists()) {
            $dir = public_path('uploads/website/downloads');
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $file = 'class-routine-demo.pdf';
            $path = $dir.DIRECTORY_SEPARATOR.$file;
            if (! is_file($path)) {
                file_put_contents($path, $this->samplePdf('Class Routine Demo'));
            }
            WebDownload::create([
                'title' => 'সাপ্তাহিক ক্লাস রুটিন (ডেমো)',
                'category' => 'রুটিন',
                'file' => 'downloads/'.$file,
                'published_on' => now()->toDateString(),
            ]);
        }
    }

    /** Demo office staff with adult photos. */
    private function officeStaff(): void
    {
        if (Employee::where('web_group', 'staff')->exists()) {
            return;
        }

        $photos = $this->adultPhotos();
        $staff = [
            ['মোঃ রফিকুল ইসলাম', 'অফিস সহকারী'],
            ['নাজমুল হাসান', 'হিসাবরক্ষক'],
            ['সালমা আক্তার', 'লাইব্রেরিয়ান'],
            ['করিম মিয়া', 'পিয়ন'],
            ['রওশন আরা', 'কম্পিউটার অপারেটর'],
        ];
        foreach ($staff as $i => [$name, $designation]) {
            Employee::create([
                'name' => $name,
                'designation' => $designation,
                'photo' => $photos[$i % count($photos)],
                'phone' => '019'.str_pad((string) (88000000 + $i), 8, '0', STR_PAD_LEFT),
                'status' => 'active',
                'web_group' => 'staff',
                'web_position' => $i + 1,
            ]);
        }
    }

    /** @return array<string, string> title => slug */
    private function pages(): array
    {
        if (WebPage::exists()) {
            return WebPage::pluck('slug', 'title')->all();
        }

        $pages = [
            'বিদ্যালয় পরিচিতি ও ইতিহাস', 'আমাদের সফলতা', 'বিদ্যালয়ের সম্পদ', 'ভবিষ্যত পরিকল্পনা',
            'স্কাউট', 'ডিবেট ক্লাব', 'খেলাধূলা', 'কম্পিউটার ল্যাব', 'বিজ্ঞান ক্লাব', 'স্কুল বার্ষিকি', 'ইংলিশ ল্যাংগুয়েজ ক্লাব',
            'নিয়ম কানুন', 'শৃঙ্খলা', 'পরীক্ষা পদ্ধতি', 'ইউনিফর্ম', 'ভর্তি প্রক্রিয়া', 'ভর্তি ও অন্যান্য ফি', 'বেতন ও ফি পরিশোধের পদ্ধতি',
        ];
        foreach ($pages as $i => $title) {
            WebPage::create(['type' => 'page', 'title' => $title, 'body' => '<h3>'.$title.'</h3>'.self::TEXT, 'position' => $i + 1, 'is_active' => true]);
        }

        $courses = [
            ['কম্পিউটার অপারেশন', '2025/06/2.jpg', '৳ ৫,০০০'], ['গ্রাফিক্স ডিজাইন', '2025/06/3.jpg', '৳ ৮,০০০'],
            ['ইলেকট্রিক্যাল ওয়্যারিং', '2025/06/4.jpg', '৳ ৬,০০০'], ['স্পোকেন ইংলিশ', '2025/06/7.jpg', '৳ ৪,০০০'],
        ];
        foreach ($courses as $i => [$title, $img, $price]) {
            WebPage::create(['type' => 'course', 'title' => $title, 'image' => self::IMG.$img, 'price' => $price, 'body' => self::TEXT, 'position' => $i + 1, 'is_active' => true]);
        }

        return WebPage::pluck('slug', 'title')->all();
    }

    /** @return array<string, string> name => slug */
    private function messages(): array
    {
        if (! WebMessage::exists()) {
            $rows = [
                ['প্রধান শিক্ষকের বাণী', 'ক্যাপ্টেন মোহাঃ আশরাফুল আলম', 'প্রধান শিক্ষক', '2025/09/principal-sir-removebg-preview.png'],
                ['চেয়ারম্যানের বাণী', 'চেয়ারম্যান', 'চেয়ারম্যান', '2025/06/1746465440-bba-2.jpg'],
                ['সভাপতির বাণী', 'সোলেমান হাসান', 'সভাপতি', '2025/05/1704330059-sp.jpg'],
                ['সহকারী প্রধান শিক্ষকের বাণী', 'আব্দুল করিম', 'সহকারী প্রধান শিক্ষক', '2025/05/1704329936-ht.jpg'],
            ];
            foreach ($rows as $i => [$heading, $name, $designation, $photo]) {
                WebMessage::create([
                    'heading' => $heading, 'name' => $name, 'designation' => $designation, 'photo' => self::IMG.$photo,
                    'body' => self::TEXT, 'position' => $i + 1, 'show_on_home' => true,
                ]);
            }
        }

        return WebMessage::pluck('slug', 'name')->all();
    }

    private function menu(array $pages, array $messages): void
    {
        if (WebMenu::exists()) {
            return;
        }

        $page = fn (string $title) => isset($pages[$title]) ? '/page/'.$pages[$title] : '#';
        $bani = array_map(fn ($slug, $name) => [$name, '/bani/'.$slug], $messages, array_keys($messages));

        $tree = [
            ['হোম', '/'],
            ['আমাদের সম্পর্কে', '#', [
                ['বাণী', '#', $bani],
                ['বিদ্যালয় পরিচিতি', $page('বিদ্যালয় পরিচিতি ও ইতিহাস')],
                ['আমাদের সফলতা', $page('আমাদের সফলতা')],
                ['বিদ্যালয়ের সম্পদ', $page('বিদ্যালয়ের সম্পদ')],
                ['ভবিষ্যত পরিকল্পনা', $page('ভবিষ্যত পরিকল্পনা')],
            ]],
            ['সহপাঠক্রমিক', '#', [
                ['স্কাউট', $page('স্কাউট')], ['ডিবেট ক্লাব', $page('ডিবেট ক্লাব')], ['খেলাধূলা', $page('খেলাধূলা')],
                ['কম্পিউটার ল্যাব', $page('কম্পিউটার ল্যাব')], ['বিজ্ঞান ক্লাব', $page('বিজ্ঞান ক্লাব')], ['স্কুল বার্ষিকি', $page('স্কুল বার্ষিকি')],
            ]],
            ['স্কুল প্রশাসন', '#', [
                ['শিক্ষক বৃন্দ', '/teachers'], ['গভর্নিং বডি', '/governing-body'], ['পরিচালনা পরিষদ', '/management-committee'],
                ['প্রাক্তন প্রধান শিক্ষক বৃন্দ', '/former-headmaster'], ['প্রাক্তন সভাপতিবৃন্দ', '/former-president'],
                ['কর্মকর্তা কর্মচারী বৃন্দ', '/office-staff'], ['দাতা', '/donor'], ['যৌন হয়রানি প্রতিরোধ কমিটি', '/harassment-committee'],
            ]],
            ['প্রাতিষ্ঠানিক কার্যক্রম', '#', [
                ['বিজ্ঞপ্তি', '/notice'], ['ইভেন্ট', '/event'], ['রুটিন', '/routine'], ['ছুটির তালিকা', '/vacation'],
                ['অনলাইন আবেদন', '/apply'], ['পরিবহন', '/transport'], ['কোর্স', '/courses'],
            ]],
            ['বিধি ও বিধান', '#', [
                ['নিয়ম কানুন', $page('নিয়ম কানুন')], ['শৃঙ্খলা', $page('শৃঙ্খলা')], ['পরীক্ষা পদ্ধতি', $page('পরীক্ষা পদ্ধতি')],
                ['ইউনিফর্ম', $page('ইউনিফর্ম')], ['ভর্তি প্রক্রিয়া', $page('ভর্তি প্রক্রিয়া')],
                ['ভর্তি ও অন্যান্য ফি', $page('ভর্তি ও অন্যান্য ফি')], ['বেতন ও ফি পরিশোধের পদ্ধতি', $page('বেতন ও ফি পরিশোধের পদ্ধতি')],
            ]],
            ['ছাত্রছাত্রী', '#', [
                ['ছাত্রছাত্রীবৃন্দ', '/student'], ['কৃতি ছাত্রছাত্রী বৃন্দ', '/scholar-students'],
                ['স্টুডেন্ট কেবিনেট', '/student-cabinet'], ['উপস্থিতি', '/student-attendance'],
            ]],
            ['ফলাফল', '#', [
                ['স্কুল পরীক্ষার ফলাফল', '/result'],
                ['পাবলিক পরীক্ষার ফলাফল', '/exam-results'],
                ['বোর্ড পরীক্ষার ফলাফল', 'http://www.educationboardresults.gov.bd/'],
            ]],
            ['গ্যালারি', '#', [['ফটো গ্যালারী', '/photo-gallery'], ['ভিডিও গ্যালারী', '/video-gallery']]],
            ['যোগাযোগ', '/contact'],
        ];

        $this->menuItems($tree, null);
    }

    /** Ensure Home exists in Website menu so Theme 1/3 never hardcode it. */
    private function ensureHomeMenu(): void
    {
        if (! WebMenu::exists()) {
            return;
        }

        if (WebMenu::whereNull('parent_id')->where('url', '/')->exists()) {
            return;
        }

        WebMenu::query()->whereNull('parent_id')->increment('position');
        WebMenu::create([
            'parent_id' => null,
            'title' => 'হোম',
            'url' => '/',
            'position' => 1,
            'new_tab' => false,
            'is_active' => true,
            'hide_on_top' => false,
        ]);
    }

    /** Remove unrelated items from the Results dropdown. */
    private function pruneResultsMenu(): void
    {
        $parent = WebMenu::whereNull('parent_id')->where('title', 'ফলাফল')->first();
        if (! $parent) {
            return;
        }

        WebMenu::where('parent_id', $parent->id)
            ->whereIn('title', ['ডাউনলোড', 'গুরুত্বপূর্ণ লিঙ্ক', 'ইংলিশ ল্যাংগুয়েজ ক্লাব'])
            ->delete();
    }

    private function videoGalleryMenu(): void
    {
        $gallery = WebMenu::whereNull('parent_id')->where('title', 'গ্যালারি')->first();
        if (! $gallery) {
            return;
        }

        WebMenu::whereNull('parent_id')->where('url', '/video-gallery')->doesntHave('children')->delete();

        if (WebMenu::where('parent_id', $gallery->id)->where('url', '/video-gallery')->exists()) {
            return;
        }

        WebMenu::create([
            'parent_id' => $gallery->id, 'title' => 'ভিডিও গ্যালারী', 'url' => '/video-gallery',
            'position' => (int) WebMenu::where('parent_id', $gallery->id)->max('position') + 1, 'new_tab' => false, 'is_active' => true,
        ]);
    }

    private function cornerLinks(array $pages): void
    {
        if (WebLink::whereIn('group', ['corner1', 'corner2', 'corner3', 'corner4'])->exists()) {
            return;
        }

        $history = isset($pages['বিদ্যালয় পরিচিতি ও ইতিহাস']) ? '/page/'.$pages['বিদ্যালয় পরিচিতি ও ইতিহাস'] : '/courses';
        $corners = [
            'corner1' => [['শিক্ষার্থী লগইন', '/student-login'], ['অভিভাবগ লগইন', '/student-login'], ['অনলাইন রেজাল্ট', '/results/public'], ['অনলাইন এডমিশন', '/apply'], ['এডমিট কার্ড', '/student-login']],
            'corner2' => [['শিক্ষক লগইন', '/admin'], ['স্টাফ লগইন', '/admin'], ['শিক্ষক মণ্ডলীদের তালিকা', '/teachers'], ['স্টাফদের তালিকা', '/office-staff'], ['লাইব্রেরিয়ান লগইন', '/admin']],
            'corner3' => [['এডমিট কার্ড ডাউনলোড', '/downloads'], ['মার্কশিট ডাউনলোড', '/downloads'], ['সার্টিফিকেট ডাউনলোড', '/downloads'], ['পরীক্ষার রুটিন', '/routine'], ['ভর্তি ফরম ডাউনলোড', '/downloads']],
            'corner4' => [['প্রতিষ্ঠানের ইতিহাস', $history], ['পরীক্ষার ফলাফল', '/result'], ['নোটিশ', '/notice'], ['ফোটো গ্যালারী', '/photo-gallery'], ['ভিডিও গ্যালারী', '/video-gallery']],
        ];
        foreach ($corners as $group => $rows) {
            foreach ($rows as $i => [$title, $url]) {
                WebLink::create(['group' => $group, 'title' => $title, 'url' => $url, 'position' => $i + 1, 'is_active' => true]);
            }
        }
    }

    /** Footer menu columns used by the redesigned site footer. */
    private function footerMenus(array $pages): void
    {
        $history = isset($pages['বিদ্যালয় পরিচিতি ও ইতিহাস']) ? '/page/'.$pages['বিদ্যালয় পরিচিতি ও ইতিহাস'] : '/courses';
        $rules = isset($pages['নিয়ম কানুন']) ? '/page/'.$pages['নিয়ম কানুন'] : '/contact';

        $menus = [
            'footer_menu_1' => [
                ['প্রতিষ্ঠানের ইতিহাস', $history],
                ['যোগাযোগ', '/contact'],
                ['টার্মস অ্যান্ড কন্ডিশন', $rules],
                ['প্রাইভেসি অ্যান্ড পলিসি', $rules],
            ],
            'footer_menu_2' => [
                ['পরীক্ষার ফলাফল', '/result'],
                ['নোটিশ', '/notice'],
                ['ফটো গ্যালারী', '/photo-gallery'],
                ['ভিডিও গ্যালারী', '/video-gallery'],
            ],
        ];

        foreach ($menus as $group => $rows) {
            if (WebLink::where('group', $group)->exists()) {
                continue;
            }
            foreach ($rows as $i => [$title, $url]) {
                WebLink::create([
                    'group' => $group,
                    'title' => $title,
                    'url' => $url,
                    'position' => $i + 1,
                    'is_active' => true,
                ]);
            }
        }
    }

    private function loginMenu(): void
    {
        if (! WebMenu::exists() || WebMenu::whereNull('parent_id')->where('title', 'লগইন')->exists()) {
            return;
        }

        $position = (int) WebMenu::whereNull('parent_id')->max('position') + 1;
        $this->menuItems([['লগইন', '#', self::LOGIN_MENU]], null);
        WebMenu::whereNull('parent_id')->where('title', 'লগইন')->update(['position' => $position, 'hide_on_top' => true]);
    }

    private function coursesMenu(): void
    {
        $activities = WebMenu::whereNull('parent_id')->where('title', 'প্রাতিষ্ঠানিক কার্যক্রম')->first();
        if (! $activities || WebMenu::where('parent_id', $activities->id)->where('url', '/courses')->exists()) {
            return;
        }

        $position = (int) WebMenu::where('parent_id', $activities->id)->max('position') + 1;
        $course = WebMenu::whereNull('parent_id')->where('url', '/courses')->doesntHave('children')->first();

        $course
            ? $course->update(['parent_id' => $activities->id, 'position' => $position])
            : WebMenu::create(['parent_id' => $activities->id, 'title' => 'কোর্স', 'url' => '/courses', 'position' => $position, 'new_tab' => false, 'is_active' => true]);
    }

    private function menuItems(array $items, ?int $parentId): void
    {
        foreach ($items as $i => $item) {
            $menu = WebMenu::create([
                'parent_id' => $parentId, 'title' => $item[0], 'url' => $item[1], 'position' => $i + 1,
                'new_tab' => (bool) preg_match('~^https?://~', $item[1]), 'is_active' => true,
            ]);
            if (! empty($item[2])) {
                $this->menuItems($item[2], $menu->id);
            }
        }
    }

    private function sliders(): void
    {
        if (WebSlider::exists()) {
            return;
        }

        foreach (['2025/05/656814653cf26.jpg', '2025/05/656814b0755d1.jpg', '2025/05/68b6889986c9b.jpg'] as $i => $img) {
            WebSlider::create(['image' => self::IMG.$img, 'position' => $i + 1, 'is_active' => true]);
        }
    }

    private function events(): void
    {
        if (WebEvent::exists()) {
            return;
        }

        $events = [
            ['বাৎসরিক ক্রীড়া প্রতিযোগিতা ২০২৫', '2025-05-28', '2025/06/5.jpeg'],
            ['বিজ্ঞান মেলা ২০২৫', '2025-05-28', '2025/06/6.jpeg'],
            ['শিক্ষক-অভিভাবক সভা ২০২৫', '2025-05-28', '2025/06/8.jpg'],
            ['বার্ষিক সাংস্কৃতিক অনুষ্ঠান ২০২৫', '2025-05-28', '2025/06/9.jpeg'],
            ['স্কুল ভর্তি পরীক্ষার তারিখ ২০২৫', '2025-05-28', null],
            ['বিশ্বকবি রবীন্দ্রনাথ ঠাকুরের ১৬৩তম জন্মবার্ষিকী উদযাপন', '2025-09-19', '2025/09/WhatsApp-Image-2024-05-27-at-4.58.40-PM2-599x400-1.jpeg'],
            ['মহান শহীদ দিবস ও আন্তর্জাতিক মাতৃভাষা দিবস উদযাপন', '2025-09-19', '2025/09/WhatsApp-Image-2024-05-27-at-5.08.50-PM2-575x400-1.jpeg'],
            ['বার্ষিক ক্রীড়া প্রতিযোগিতার সমাপনী দিবস ও পুরস্কার বিতরণ অনুষ্ঠান', '2025-09-19', '2025/09/WhatsApp-Image-2024-05-27-at-5.16.18-PM1-600x400-1.jpeg'],
        ];
        foreach ($events as [$title, $date, $img]) {
            WebEvent::create(['title' => $title, 'event_date' => $date, 'image' => $img ? self::IMG.$img : null, 'body' => self::TEXT]);
        }
    }

    private function people(): void
    {
        if (WebPerson::exists()) {
            return;
        }

        $groups = [
            'governing' => [
                ['সালেহ উদ্দীন', 'সভাপতি', 'উপজেলা নির্বাহী কর্মকর্তা'],
                ['শফিকুল ইসলাম', 'সদস্য সচিব', 'প্রধান শিক্ষক'],
                ['আরিফুল হক', 'শিক্ষক প্রতিনিধি', 'নির্বাচিত শিক্ষক'],
                ['সুলতানা আক্তার', 'শিক্ষক প্রতিনিধি', 'নির্বাচিত শিক্ষক'],
            ],
            'harassment' => [
                ['জনাব মোঃ ইসমাইল হোসেন', 'সহকারী প্রধান শিক্ষক', 'আহবায়ক'],
                ['জনাব মোঃ শাহীনূর রহমান', 'সিনিয়র শিক্ষক', 'সদস্য'],
            ],
            'management' => [
                ['সোলেমান হাসান', 'সভাপতি', 'সভাপতি'],
                ['আব্দুল করিম', 'প্রধান শিক্ষক', 'সদস্য সচিব'],
            ],
            'former_headmaster' => [['মোঃ আব্দুল হামিদ', null, 'প্রধান শিক্ষক', '১৯৯০ - ২০০৫']],
            'former_president' => [['আলহাজ্ব মোঃ রফিকুল ইসলাম', null, 'সভাপতি', '২০০৫ - ২০১৫']],
            'donor' => [['জনাব মোঃ আমজাদ হোসেন', 'জমি দাতা', 'প্রতিষ্ঠাতা']],
        ];
        $photos = $this->adultPhotos();
        $n = 0;
        foreach ($groups as $group => $rows) {
            foreach ($rows as $i => $r) {
                WebPerson::create([
                    'group' => $group, 'name' => $r[0], 'category' => $r[1], 'designation' => $r[2],
                    'period' => $r[3] ?? null, 'position' => $i + 1,
                    'photo' => $photos[$n % count($photos)],
                    'phone' => '018'.str_pad((string) (17000000 + $n), 8, '0', STR_PAD_LEFT),
                ]);
                $n++;
            }
        }

        foreach ([['সুরাইয়া জাহান আইমুন', '4', 'দশম শ্রেণী', 'সভাপতি'], ['সারিয়া জাহান', '8', 'দশম শ্রেণী', 'সদস্য']] as $i => [$name, $roll, $class, $designation]) {
            WebPerson::create(['group' => 'cabinet', 'name' => $name, 'roll' => $roll, 'class_name' => $class, 'designation' => $designation, 'position' => $i + 1]);
        }
        WebPerson::create(['group' => 'scholar', 'name' => 'আরিফ হোসেন', 'category' => 'এস.এস.সি', 'period' => '২০২৫', 'designation' => 'জিপিএ ৫.০০', 'note' => 'বিজ্ঞান বিভাগ থেকে জিপিএ ৫.০০ পেয়ে উত্তীর্ণ।', 'position' => 1]);
    }

    private function links(): void
    {
        if (WebLink::exists()) {
            return;
        }

        $groups = [
            'ticker' => [
                ['পরীক্ষামূলক কনটেন্ট দেখে বিভ্রান্ত হবেন না।', '/notice'],
                ['আসসালামু আলাইকুম।', '/notice'],
                ['নিয়মিত বিদ্যালয় তথা ক্লাশে উপস্থিত থাকা একান্ত আবশ্যক।', '/notice'],
            ],
            'students_corner' => [
                ['ভিডিও গ্যালারী', '/video-gallery'], ['ফটো গ্যালারী', '/photo-gallery'], ['নোটিশ', '/notice'],
                ['প্রতিষ্ঠানের ইতিহাস', '/courses'], ['পরীক্ষার ফলাফল', '/result'],
            ],
            'important' => [
                ['বাংলাদেশ সেনাবাহিনী', 'https://join.army.mil.bd/'], ['বাংলাদেশ জাতীয় সংসদ', 'https://www.parliament.gov.bd/'],
                ['প্রধান উপদেষ্টার কার্যালয়', 'https://cao.gov.bd/'], ['মাধ্যমিক ও উচ্চ শিক্ষা অধিদপ্তর', 'https://www.dshe.gov.bd/'],
                ['শিক্ষা বোর্ড ফলাফল', 'http://www.educationboardresults.gov.bd/'],
            ],
            'services' => [
                ['ই-ফর্ম পূরণ', 'https://banbeis.gov.bd/', '2025/05/4.jpg'],
                ['ফলাফল সংরক্ষণাগার', 'https://banbeis.gov.bd/', '2025/06/logo1-300x298.png'],
                ['এমপিও তথ্য', 'https://emis.gov.bd/', '2025/09/menu01.png'],
                ['ডাউনলোড যোগ্য ফর্ম', '/downloads', '2025/09/menu03.png'],
                ['বেনবেইজ', 'https://banbeis.gov.bd/', '2025/09/Editedbangladesh-parliament_1125-295x300.png'],
                ['এডুকেশন ফলাফল', 'http://www.educationboardresults.gov.bd/', '2025/09/logo.png'],
            ],
            'logins' => [
                ['এডমিন লগিন', '/admin', '2025/10/software-engineer.png'],
                ['ইউজার লগিন', '/admin', '2025/10/admin.png'],
                ['শিক্ষক লগিন', '/admin', '2025/10/classroom-lesson.png'],
                ['শিক্ষার্থী লগিন', '/student-login', '2025/10/student.png'],
                ['রেজাল্ট ভিউ', '/results/public', '2025/10/research.png'],
                ['ভর্তি আবেদন', '/apply', '2025/10/contract.png'],
            ],
            'more_links' => [
                ['a2i', 'http://www.a2i.pmo.gov.bd/', '2025/10/a2i.png'],
                ['NANL', 'http://www.nanl.gov.bd/', '2025/10/ein.png'],
                ['ফরম', 'http://forms.portal.gov.bd/', '2025/10/formP.png'],
                ['ভর্তির আবেদন', 'http://www.bangladesh.gov.bd/', '2025/10/icon-admission.png'],
                ['সেবা কুঞ্জ', 'http://services.portal.gov.bd/', '2025/10/services_portal_bn.png'],
                ['মাউশি', 'http://www.dshe.gov.bd/', '2025/10/board.png'],
            ],
            'universities' => [
                ['University of Dhaka', 'https://www.du.ac.bd/'], ['University of Chittagong', 'https://cu.ac.bd/'],
                ['Jahangirnagar University', 'https://www.juniv.edu/'], ['Khulna University', 'https://ku.ac.bd/'],
                ['Rajshahi University', 'https://www.ru.ac.bd/'], ['Jagannath University', 'https://jnu.ac.bd/'],
                ['Begum Rokeya University', 'https://brur.ac.bd/'], ['Islamic University, Kushtia', 'https://iu.ac.bd/'],
                ['HSTU', 'https://hstu.ac.bd/'], ['BUET', 'https://www.buet.ac.bd/'],
            ],
            'social' => [
                ['Facebook', 'https://www.facebook.com/', '2025/10/facebook-32x32-1.png'],
                ['Twitter', 'https://twitter.com/', '2025/10/twitter-32x32-1.png'],
                ['YouTube', 'https://www.youtube.com/', '2025/10/youtube-32x32-1.png'],
                ['Flickr', 'https://www.flickr.com/', '2025/10/flickr-32x32-2.png'],
            ],
        ];
        foreach ($groups as $group => $rows) {
            foreach ($rows as $i => $r) {
                WebLink::create([
                    'group' => $group, 'title' => $r[0], 'url' => $r[1], 'image' => isset($r[2]) ? self::IMG.$r[2] : null,
                    'position' => $i + 1, 'is_active' => true,
                ]);
            }
        }
    }

    private function boardResults(): void
    {
        if (WebBoardResult::exists()) {
            return;
        }

        WebBoardResult::create(['exam' => 'এস.এস.সি', 'year' => 2025, 'examinees' => 97, 'passed' => 84, 'a_plus' => 2, 'a' => 24, 'a_minus' => 21, 'b' => 24, 'c' => 12, 'd' => 1, 'f' => 13]);
        WebBoardResult::create(['exam' => 'এস.এস.সি', 'year' => 2024, 'examinees' => 90, 'passed' => 81, 'a_plus' => 5, 'a' => 20, 'a_minus' => 22, 'b' => 18, 'c' => 14, 'd' => 2, 'f' => 9]);
        WebBoardResult::create(['exam' => 'জে.এস.সি', 'year' => 2021, 'examinees' => 220, 'passed' => 220, 'a_plus' => 0, 'a' => 0, 'a_minus' => 0, 'b' => 0, 'c' => 0, 'd' => 0, 'f' => 0]);
    }

    private function gallery(): void
    {
        if (! WebAlbum::exists()) {
            $albums = [
                'বার্ষিক ক্রীড়া প্রতিযোগিতা' => ['2025/06/2.jpg', '2025/06/3.jpg', '2025/06/4.jpg', '2025/06/5.jpeg'],
                'বিজ্ঞান মেলা' => ['2025/06/6.jpeg', '2025/06/7.jpg', '2025/06/8.jpg', '2025/06/9.jpeg'],
                'ক্যাম্পাস' => ['2025/09/1-1.jpg', '2025/09/2-1.jpg', '2025/09/3-1.jpg'],
            ];
            $position = 1;
            foreach ($albums as $title => $photos) {
                $album = WebAlbum::create(['title' => $title, 'cover' => self::IMG.$photos[0], 'position' => $position++]);
                foreach ($photos as $i => $img) {
                    $album->photos()->create(['image' => self::IMG.$img, 'position' => $i + 1]);
                }
            }
        }

        $videos = [
            ['জাতীয় সংগীত', 'বিদ্যালয়ের ভিডিও', 'https://www.youtube.com/watch?v=0V2kM1_nQDc'],
            ['স্বাধীনতা দিবস অনুষ্ঠান', 'বিদ্যালয়ের ভিডিও', 'https://www.youtube.com/watch?v=9bZkp7q19f0'],
            ['বার্ষিক ক্রীড়া প্রতিযোগিতা', 'অনুষ্ঠান', 'https://www.youtube.com/watch?v=kJQP7kiw5Fk'],
            ['বিজ্ঞান মেলা হাইলাইটস', 'অনুষ্ঠান', 'https://www.youtube.com/watch?v=fJ9rUzIMcZQ'],
        ];

        if (WebVideo::count() < count($videos)) {
            foreach ($videos as $i => [$title, $album, $url]) {
                if (WebVideo::where('title', $title)->exists()) {
                    continue;
                }
                WebVideo::create([
                    'title' => $title,
                    'album' => $album,
                    'url' => $url,
                    'position' => $i + 1,
                ]);
            }
        }

        WebVideo::whereNull('album')->orWhere('album', '')->update(['album' => 'বিদ্যালয়ের ভিডিও']);
    }
}
