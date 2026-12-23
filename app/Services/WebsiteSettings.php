<?php

namespace App\Services;

use App\Models\Setting;
use App\Support\WebUploads;
use Illuminate\Support\Facades\DB;

/**
 * Everything on the public website that is not a list: colours, banner, contact details, section titles,
 * on/off switches, social links and footer text. Stored in the `settings` table with a `web_` prefix.
 */
class WebsiteSettings
{
    public function __construct(private readonly SiteSettings $site) {}

    /**
     * Sections shown as tabs in the admin. Field: [label, type, default, hint?].
     * Types: color, text, textarea, number, toggle, image, file.
     */
    public static function schema(): array
    {
        $on = fn (string $label, string $hint = '') => [$label, 'toggle', '1', $hint];

        return [
            'colors' => [
                'title' => 'Colours',
                'fields' => [
                    'web_color_primary' => ['Main colour (menu, headings, footer)', 'color', '#004e5d'],
                    'web_color_primary_dark' => ['Dark shade (menu hover)', 'color', '#033d48'],
                    'web_color_primary_light' => ['Light shade (gradients)', 'color', '#0b7d92'],
                    'web_color_accent' => ['Accent (link hover, highlights)', 'color', '#ff0000'],
                    'web_color_menu_text' => ['Menu text', 'color', '#ffffff'],
                    'web_color_home_bg' => ['Home button (menu)', 'color', '#b5001f'],
                    'web_color_submenu_bg' => ['Dropdown menu background', 'color', '#ffffe0'],
                    'web_color_submenu_text' => ['Dropdown menu text', 'color', '#000000'],
                    'web_color_ticker_bg' => ['Scrolling news bar', 'color', '#004e5d'],
                    'web_color_ticker_text' => ['Scrolling news text', 'color', '#ffffff'],
                    'web_color_title_bg' => ['School name bar', 'color', '#cecdcd'],
                    'web_color_footer_bg' => ['Footer background', 'color', '#004e5d'],
                    'web_color_footer_text' => ['Footer text', 'color', '#ffffff'],
                    'web_color_copyright_bg' => ['Copyright bar background', 'color', '#000000'],
                    'web_color_copyright_text' => ['Copyright bar text', 'color', '#cdcccc'],
                    'web_color_text' => ['Body text', 'color', '#333333'],
                    'web_color_body_bg' => ['Page background', 'color', '#ffffff'],
                    'web_body_bg_image' => ['Page background picture', 'image', '/site/images/uploads/2025/10/web-bg.jpg', 'Repeated behind the page. Remove it for a plain colour.'],
                ],
            ],
            'header' => [
                'title' => 'Header & contact',
                'fields' => [
                    'web_school_name' => ['School name', 'text', '', 'Shown above the slider. Empty = the software name from General settings.'],
                    'web_banner_desktop' => ['Banner (desktop)', 'image', '', 'Full-width header picture, about 1100 × 200 px. Empty shows the school name.'],
                    'web_banner_mobile' => ['Banner (mobile)', 'image', '', 'Shown in the phone header. Empty shows the school name.'],
                    'web_eiin' => ['EIIN / code line', 'text', ''],
                    'web_college_code' => ['College / institute code', 'text', ''],
                    'web_phone' => ['Phone', 'text', ''],
                    'web_email' => ['Email', 'text', ''],
                    'web_address' => ['Address', 'textarea', ''],
                    'web_show_clock' => $on('Show date & clock'),
                    'web_show_anthem' => $on('Show national anthem player'),
                    'web_anthem_label' => ['National anthem label', 'text', 'জাতীয় সংগীত'],
                    'web_anthem_audio' => ['National anthem audio (MP3)', 'file', ''],
                    'web_meta_description' => ['Search engine description', 'textarea', ''],
                    'web_meta_keywords' => ['Search engine keywords', 'text', ''],
                ],
            ],
            'home' => [
                'title' => 'Home page',
                'fields' => [
                    'web_show_slider' => $on('Show slider'),
                    'web_show_events' => $on('Show recent events box'),
                    'web_title_events' => ['Recent events title', 'text', 'সাম্প্রতিক কার্যক্রম'],
                    'web_events_count' => ['Events shown', 'number', '8'],
                    'web_events_more' => ['"All events" button text', 'text', 'সব কার্যক্রম দেখুন'],
                    'web_show_digital' => $on('Show digital content box'),
                    'web_digital_title' => ['Digital content title', 'text', 'Digital Content'],
                    'web_digital_text' => ['Digital content link text', 'text', 'Click Here'],
                    'web_digital_url' => ['Digital content link', 'text', 'https://www.teachers.gov.bd/'],
                    'web_show_ticker' => $on('Show scrolling news bar', 'Items come from "Links & tickers" (group: Scrolling news) and pinned public notices.'),
                    'web_ticker_speed' => ['Scrolling speed (1-10)', 'number', '3'],
                    'web_show_messages' => $on('Show messages (বাণী)'),
                    'web_show_governing' => $on('Show governing body table'),
                    'web_title_governing' => ['Governing body title', 'text', 'বর্তমান গভর্নিং বডির নামের তালিকা'],
                    'web_show_teachers' => $on('Show teachers slider'),
                    'web_title_teachers' => ['Teachers title', 'text', 'শিক্ষক-শিক্ষিকা কর্ণার'],
                    'web_show_harassment' => $on('Show harassment committee table'),
                    'web_title_harassment' => ['Harassment committee title', 'text', 'যৌন হয়রানি প্রতিরোধ কমিটি নামের তালিকা'],
                    'web_show_cabinet' => $on('Show student cabinet table'),
                    'web_title_cabinet' => ['Student cabinet title', 'text', 'স্টুডেন্ট কেবিনেট নামের তালিকা'],
                    'web_title_students_corner' => ['Students corner title', 'text', 'Students Corner'],
                    'web_show_students_corner' => $on('Show students corner'),
                    'web_show_attendance' => $on('Show daily attendance tables'),
                    'web_title_attendance' => ['Attendance title', 'text', 'শিক্ষক, কর্মচারী ও শিক্ষার্থীদের প্রাত্যহিক হাজিরা তথ্য'],
                    'web_attendance_note' => ['Attendance note (date box)', 'textarea', 'গণপ্রজাতন্ত্রী বাংলাদেশ সরকারের মাধ্যমিক ও উচ্চ মাধ্যমিক শিক্ষা অধিদপ্তরের পরিপত্র অনুযায়ী ওয়েবসাইটের মাধ্যমে শিক্ষক, কর্মচারী ও শিক্ষার্থীদের প্রাত্যহিক হাজিরা তথ্যের বিবরণী।'],
                    'web_show_intro' => $on('Show school intro block', 'Uses Website settings intro fields. Falls back to Theme 3 intro if empty.'),
                    'web_intro_title' => ['Intro title', 'text', '', 'Empty uses the CMS page title (পরিচিতি / ইতিহাস) when available.'],
                    'web_intro_body' => ['Intro text', 'textarea', '', 'Empty uses the first matching CMS page body (পরিচিতি / ইতিহাস).'],
                    'web_intro_image' => ['Intro picture', 'image', ''],
                    'web_title_ticker_tag' => ['Scrolling news tag', 'text', 'নোটিশ'],
                    'web_label_read_more' => ['Read more label', 'text', 'আরও পড়ুন'],
                    'web_show_photos' => $on('Show photo gallery on home'),
                    'web_title_photos' => ['Photo gallery title', 'text', 'ফটো গ্যালারী'],
                    'web_label_all_photos' => ['All photos link text', 'text', 'সব ছবি'],
                    'web_show_videos' => $on('Show video gallery on home'),
                    'web_title_videos' => ['Video gallery title', 'text', 'ভিডিও গ্যালারী'],
                    'web_label_all_videos' => ['All videos link text', 'text', 'সব ভিডিও'],
                    'web_show_notices' => ['Show notices strip on home', 'toggle', '0'],
                    'web_title_notices' => ['Notices strip title', 'text', 'বিজ্ঞপ্তি'],
                    'web_show_downloads' => ['Show downloads strip on home', 'toggle', '0'],
                    'web_title_downloads' => ['Downloads strip title', 'text', 'ডাউনলোড'],
                    'web_show_scholars' => ['Show scholars strip on home', 'toggle', '0'],
                    'web_title_scholars' => ['Scholars strip title', 'text', 'কৃতি ছাত্রছাত্রী বৃন্দ'],
                    'web_show_corners' => ['Show corner boxes (below attendance)', 'toggle', '0', 'Links come from "Links & tickers" (groups: Corner box 1–4). Off by default.'],
                    'web_corner1_title' => ['Corner box 1 title', 'text', 'শিক্ষার্থী ও অভিভাবগদের কর্ণার'],
                    'web_corner1_color' => ['Corner box 1 colour', 'color', '#a8304a'],
                    'web_corner1_icon' => ['Corner box 1 icon', 'image', '/site/images/corner/students.png'],
                    'web_corner2_title' => ['Corner box 2 title', 'text', 'শিক্ষক ও স্টাফদের কর্ণার'],
                    'web_corner2_color' => ['Corner box 2 colour', 'color', '#0a8a46'],
                    'web_corner2_icon' => ['Corner box 2 icon', 'image', '/site/images/corner/teachers.png'],
                    'web_corner3_title' => ['Corner box 3 title', 'text', 'সকল ডাউনলোড'],
                    'web_corner3_color' => ['Corner box 3 colour', 'color', '#a05a00'],
                    'web_corner3_icon' => ['Corner box 3 icon', 'image', '/site/images/corner/download.png'],
                    'web_corner4_title' => ['Corner box 4 title', 'text', 'একাডেমিক তথ্য'],
                    'web_corner4_color' => ['Corner box 4 colour', 'color', '#6b1670'],
                    'web_corner4_icon' => ['Corner box 4 icon', 'image', '/site/images/corner/academic.png'],
                    'web_title_important_links' => ['Important links title', 'text', 'Important Links'],
                    'web_show_counter' => $on('Show visitor counter'),
                    'web_title_counter' => ['Visitor counter title', 'text', 'ভিজিটর কাউন্টার'],
                    'web_ad_image' => ['Side banner picture', 'image', ''],
                    'web_ad_url' => ['Side banner link', 'text', ''],
                    'web_show_results' => $on('Show board exam results'),
                    'web_title_results' => ['Board results title', 'text', 'জে.এস.সি, এস.এস.সি ও এস.এস.সি ভোকেশনাল পাবলিক পরীক্ষার ফলাফল'],
                    'web_label_grade_aplus' => ['Result grade: A+', 'text', 'A+'],
                    'web_label_grade_a' => ['Result grade: A', 'text', 'A'],
                    'web_label_grade_aminus' => ['Result grade: A-', 'text', 'A-'],
                    'web_label_grade_b' => ['Result grade: B', 'text', 'B'],
                    'web_label_grade_c' => ['Result grade: C', 'text', 'C'],
                    'web_label_grade_d' => ['Result grade: D', 'text', 'D'],
                    'web_label_grade_f' => ['Result grade: F', 'text', 'F'],
                    'web_show_services' => $on('Show service boxes'),
                    'web_show_logins' => $on('Show login boxes'),
                ],
            ],
            'social' => [
                'title' => 'Social & contact page',
                'fields' => [
                    'web_show_youtube' => $on('Show YouTube box'),
                    'web_youtube_title' => ['YouTube box title', 'text', 'ইউটিউবে আমরা'],
                    'web_youtube_url' => ['YouTube channel link', 'text', ''],
                    'web_youtube_button' => ['YouTube button text', 'text', 'সাবস্ক্রাইব করুন', 'Shown inside the round button. A background video replaces it.'],
                    'web_youtube_video' => ['YouTube box background video', 'text', '', 'An MP4 link plays inside the button. A YouTube link shows that video’s picture.'],
                    'web_show_facebook' => $on('Show Facebook page box', 'Shown under the visitor counter. Turn off to hide it.'),
                    'web_facebook_title' => ['Facebook box title', 'text', 'ফেসবুকে আমরা'],
                    'web_facebook_page' => ['Facebook page link', 'text', '', 'The page that opens from this box. Empty keeps the box, without a link.'],
                    'web_facebook_cover' => ['Facebook cover photo', 'image', '', 'About 820 × 312 px. Empty uses the desktop banner.'],
                    'web_facebook_logo' => ['Facebook page profile picture', 'image', '', 'Square picture. Empty shows the Facebook icon.'],
                    'web_facebook_name' => ['Facebook page name', 'text', '', 'Empty uses the school name.'],
                    'web_facebook_followers' => ['Facebook followers text', 'text', '', 'For example: ১২ হাজার ফলোয়ার'],
                    'web_whatsapp' => ['WhatsApp number (chat bubble)', 'text', '', 'Country code + number, digits only. Empty hides the bubble.'],
                    'web_map_embed' => ['Google map link (contact page)', 'textarea', '', 'Google Maps → Share → Embed a map → copy the src="..." link.'],
                ],
            ],
            'pages' => [
                'title' => 'Inner pages',
                'fields' => [
                    'web_show_students' => $on('Show the students list', 'Photo, name, class and roll of active students on /student.'),
                    'web_page_title_notices' => ['Page title: notices', 'text', 'বিজ্ঞপ্তি'],
                    'web_page_title_teachers' => ['Page title: teachers', 'text', 'শিক্ষক মণ্ডলী'],
                    'web_page_title_downloads' => ['Page title: downloads', 'text', 'ডাউনলোড'],
                    'web_page_title_events' => ['Page title: events', 'text', 'ইভেন্ট'],
                    'web_page_title_contact' => ['Page title: contact', 'text', 'যোগাযোগ'],
                    'web_page_title_albums' => ['Page title: photo gallery', 'text', 'ফটো গ্যালারী'],
                    'web_page_title_videos' => ['Page title: video gallery', 'text', 'ভিডিও গ্যালারী'],
                    'web_page_title_links' => ['Page title: important links', 'text', 'সকল গুরুত্বপূর্ণ লিঙ্ক'],
                    'web_page_title_routine' => ['Page title: routine', 'text', 'রুটিন'],
                    'web_page_title_holidays' => ['Page title: holidays', 'text', 'ছুটির তালিকা'],
                    'web_page_title_students' => ['Page title: students', 'text', 'ছাত্র-ছাত্রী'],
                    'web_page_title_attendance' => ['Page title: attendance', 'text', 'উপস্থিতি'],
                    'web_page_title_transport' => ['Page title: transport', 'text', 'পরিবহন'],
                    'web_page_title_courses' => ['Page title: courses', 'text', 'আমাদের কোর্স'],
                    'web_page_title_scholars' => ['Page title: scholars', 'text', 'কৃতি ছাত্রছাত্রী বৃন্দ'],
                    'web_course_enroll_title' => ['Course page: call-to-action title', 'text', 'শেখা শুরু করার জন্য প্রস্তুত?'],
                    'web_course_enroll_text' => ['Course page: call-to-action text', 'text', 'হাজার হাজার শিক্ষার্থীর সাথে যোগ দিন যারা এই কোর্সের মাধ্যমে তাদের ক্যারিয়ার পরিবর্তন করেছেন।'],
                    'web_course_enroll_button' => ['Course page: button text', 'text', 'শুরু করুন'],
                    'web_course_enroll_url' => ['Course page: button link', 'text', '/contact'],
                ],
            ],
            'footer' => [
                'title' => 'Footer',
                'fields' => [
                    'web_footer_menu1_title' => ['Footer menu 1 title', 'text', 'ফুটার মেনু'],
                    'web_footer_menu2_title' => ['Footer menu 2 title', 'text', 'ফুটার মেনু'],
                    'web_footer_more_title' => ['Footer logos title', 'text', 'More Links'],
                    'web_footer_uni_title' => ['Footer list title', 'text', 'University of Bangladesh'],
                    'web_footer_contact_title' => ['Footer contact title', 'text', 'যোগাযোগের ঠিকানা'],
                    'web_copyright' => ['Copyright text', 'text', '© সকল কিছুর স্বত্বাধিকার: {school}', '{school} and {year} are filled in automatically.'],
                    'web_support_label' => ['Support label', 'text', 'সকল কারিগরী সহযোগিতায়:'],
                    'web_support_name' => ['Support name', 'text', 'Surokkha IT'],
                    'web_support_url' => ['Support link', 'text', 'https://surokkhait.com/'],
                ],
            ],
            'labels' => [
                'title' => 'Words on the website',
                'fields' => [
                    'web_home_label' => ['Home (phone tab / fallback label)', 'text', 'হোম', 'Main nav Home comes from Website menu (সাইট মেনু). This label is for the phone tab bar.'],
                    'web_menu_label' => ['Menu button', 'text', 'মেনু'],
                    'web_tab_notice_label' => ['Phone tab: notices', 'text', 'নোটিশ'],
                    'web_tab_notice_url' => ['Phone tab: notices link', 'text', '/notice'],
                    'web_tab_result_label' => ['Phone tab: results', 'text', 'ফলাফল'],
                    'web_tab_result_url' => ['Phone tab: results link', 'text', '/result'],
                    'web_tab_gallery_label' => ['Phone tab: gallery', 'text', 'গ্যালারি'],
                    'web_tab_gallery_url' => ['Phone tab: gallery link', 'text', '/photo-gallery'],
                    'web_label_name' => ['Column: name', 'text', 'নাম'],
                    'web_label_category' => ['Column: category', 'text', 'ক্যাটাগরি'],
                    'web_label_designation' => ['Column: designation', 'text', 'পদবী'],
                    'web_label_roll' => ['Column: roll', 'text', 'রোল'],
                    'web_label_class' => ['Column: class', 'text', 'শ্রেণী'],
                    'web_label_student_attendance' => ['Student attendance heading', 'text', 'শিক্ষার্থী হাজিরা তথ্য'],
                    'web_label_class_count' => ['Column: number of students', 'text', 'শিক্ষার্থীর সংখ্যা'],
                    'web_label_present' => ['Column: present', 'text', 'উপস্থিত'],
                    'web_label_date' => ['Column: date', 'text', 'তারিখ'],
                    'web_label_staff_attendance' => ['Teacher and staff attendance heading', 'text', 'শিক্ষক/কর্মচারী হাজিরা'],
                    'web_label_teacher_attendance' => ['Teacher attendance heading', 'text', 'শিক্ষক হাজিরা তথ্য'],
                    'web_label_teacher_count' => ['Column: teachers', 'text', 'শিক্ষক সংখ্যা'],
                    'web_label_staff_row' => ['Staff attendance heading', 'text', 'কর্মচারী হাজিরা তথ্য'],
                    'web_label_staff_count' => ['Column: staff', 'text', 'কর্মচারী সংখ্যা'],
                    'web_label_leave' => ['Column: leave', 'text', 'ছুটি'],
                    'web_label_absent' => ['Column: absent', 'text', 'অনুপস্থিত'],
                    'web_label_visitors' => ['Total visitors', 'text', 'মোট ভিজিটর'],
                    'web_label_visitors_today' => ['Visitors today', 'text', 'আজকের ভিজিটর'],
                    'web_label_facebook_follow' => ['Facebook follow button', 'text', 'ফলো করুন'],
                    'web_label_facebook_open' => ['Facebook page button', 'text', 'পেইজ দেখুন'],
                    'web_label_facebook_fallback' => ['Facebook page subtitle', 'text', 'অফিসিয়াল ফেসবুক পেইজ'],
                    'web_label_result_suffix' => ['Result table suffix', 'text', 'ফলাফল'],
                    'web_label_year' => ['Column: year', 'text', 'সাল'],
                    'web_label_examinees' => ['Column: examinees', 'text', 'মোট পরীক্ষার্থী'],
                    'web_label_passed' => ['Column: passed', 'text', 'মোট পাশ'],
                    'web_label_percent' => ['Column: percent', 'text', 'শতকরা'],
                ],
            ],
        ];
    }

    /** @return array<string, array{0: string, 1: string, 2: string, 3?: string}> */
    public static function fields(): array
    {
        return collect(self::schema())->flatMap(fn ($section) => $section['fields'])->all();
    }

    public function get(string $key): string
    {
        $field = self::fields()[$key] ?? null;
        $value = $this->site->get($key);

        return $value === null ? (string) ($field[2] ?? '') : (string) $value;
    }

    public function on(string $key): bool
    {
        return $this->get($key) === '1';
    }

    public function url(string $key): ?string
    {
        return WebUploads::url($this->get($key) ?: null);
    }

    /** Values for every field, with file fields resolved to URLs. */
    public function values(): array
    {
        return collect(self::fields())->map(fn ($field, $key) => in_array($field[1], ['image', 'file'], true) ? $this->url($key) : $this->get($key))->all();
    }

    public function schoolName(): string
    {
        return $this->get('web_school_name') ?: ($this->site->get('site_name') ?: config('app.name'));
    }

    /** CSS custom properties for the colour settings. */
    public function cssVariables(): string
    {
        $vars = [];

        foreach (self::schema()['colors']['fields'] as $key => $field) {
            if ($field[1] !== 'color') {
                continue;
            }

            $value = $this->get($key);
            $value = preg_match('/^#[0-9a-fA-F]{3,8}$/', $value) ? $value : $field[2];
            $vars[] = '--web-'.str_replace('_', '-', substr($key, strlen('web_color_'))).':'.$value;
        }

        $bg = $this->url('web_body_bg_image');
        $vars[] = '--web-body-bg-image:'.($bg ? 'url("'.e($bg).'")' : 'none');

        $readMore = str_replace(['\\', '"'], ['\\\\', '\\"'], $this->get('web_label_read_more') ?: 'আরও পড়ুন');
        $vars[] = '--web-label-read-more:"'.$readMore.'"';

        return ':root{'.implode(';', $vars).'}';
    }

    /**
     * Visitor counter, counted once per browser session. Updated in place so the settings cache is not flushed.
     */
    /** @return array{total: int, today: int} */
    public function countVisit(bool $newVisit): array
    {
        $today = now()->toDateString();
        $schoolId = app(SchoolContext::class)->id();

        $scoped = fn () => Setting::query()->when(
            $schoolId === null,
            fn ($q) => $q->whereNull('school_id'),
            fn ($q) => $q->where('school_id', $schoolId)
        );

        if ($newVisit) {
            $updated = $scoped()->where('key', 'web_hits')->update(['value' => DB::raw('CAST(value AS UNSIGNED) + 1')]);

            if (! $updated) {
                Setting::create(['school_id' => $schoolId, 'key' => 'web_hits', 'value' => '1']);
            }

            $day = $scoped()->where('key', 'web_hits_day')->value('value');
            [$date, $count] = array_pad(explode('|', (string) $day), 2, 0);
            Setting::updateOrCreate(
                ['school_id' => $schoolId, 'key' => 'web_hits_day'],
                ['value' => $today.'|'.($date === $today ? (int) $count + 1 : 1)]
            );
        }

        [$date, $count] = array_pad(explode('|', (string) $scoped()->where('key', 'web_hits_day')->value('value')), 2, 0);

        return [
            'total' => (int) $scoped()->where('key', 'web_hits')->value('value'),
            'today' => $date === $today ? (int) $count : 0,
        ];
    }
}
