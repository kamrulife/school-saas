<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Services\SiteSettings;
use App\Services\WebsiteSettings;
use App\Support\Theme2Demo;
use App\Support\Theme4Demo;
use App\Support\WebUploads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FrontendThemeController extends Controller
{
    private const BOX_TITLES = [
        1 => 'শিক্ষার্থী ও অভিভাবকদের কর্ণার',
        2 => 'শিক্ষক ও স্টাফদের কর্ণার',
        3 => 'সকল ডাউনলোড',
        4 => 'একাডেমিক তথ্য',
        5 => 'আইন ও বিধি',
        6 => 'কর্মসম্পাদন ব্যবস্থাপনা',
        7 => 'বিভিন্ন বাতায়ন',
        8 => 'জরূরি কল',
    ];

    private const T4_BOX_TITLES = [
        1 => 'শিক্ষার্থী ও অভিভাবকদের কর্ণার',
        2 => 'শিক্ষক ও স্টাফদের কর্ণার',
        3 => 'সকল ডাউনলোড',
        4 => 'একাডেমিক তথ্য',
    ];

    public function __construct(private readonly SiteSettings $site) {}

    public function edit(): Response
    {
        return Inertia::render('Admin/Website/Theme', [
            'theme' => in_array($this->site->get('frontend_theme'), ['1', '2', '3', '4'], true) ? $this->site->get('frontend_theme') : '1',
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['theme' => ['required', 'in:1,2,3,4']]);
        $this->site->set(['frontend_theme' => $data['theme']]);
        Activity::record($request->user()->id, 'website.theme', 'Selected frontend design '.$data['theme']);

        $message = match ($data['theme']) {
            '2' => 'ডিজাইন ২ চালু হয়েছে।',
            '3' => 'ডিজাইন ৩ চালু হয়েছে।',
            '4' => 'ডিজাইন ৪ চালু হয়েছে।',
            default => 'ডিজাইন ১ চালু হয়েছে।',
        };

        return back()->with('success', $message);
    }

    public function themeTwo(): Response
    {
        $value = fn (string $key, string $default = '') => ($stored = $this->site->get($key)) === null || $stored === '' ? $default : (string) $stored;
        $demo = Theme2Demo::all();
        $about = Theme2Demo::page('about');

        $values = [
            't2_name' => $value('t2_name', $demo['name']),
            't2_address' => $value('t2_address', $demo['address']),
            't2_map' => $value('t2_map', ''),
            't2_phone' => $value('t2_phone', $demo['phone']),
            't2_email' => $value('t2_email', $demo['email']),
            't2_tagline' => $value('t2_tagline', 'শিক্ষা, শৃঙ্খলা ও আলোকিত ভবিষ্যৎ'),
            't2_hero_title' => $value('t2_hero_title'),
            't2_hero_text' => $value('t2_hero_text', 'নোটিশ, ফলাফল, ভর্তি ও শিক্ষকদের তথ্য একসাথে।'),
            't2_primary' => $value('t2_primary', '#3a6351'),
            't2_accent' => $value('t2_accent', '#e48257'),
            't2_show_slider' => $value('t2_show_slider', '1') === '1',
            't2_show_events' => $value('t2_show_events', '1') === '1',
            't2_show_teachers' => $value('t2_show_teachers', '1') === '1',
            't2_show_messages' => $value('t2_show_messages', '1') === '1',
            'logo_url' => WebUploads::url($this->site->get('t2_logo') ?: null),
            'banner_url' => WebUploads::url($this->site->get('t2_banner') ?: null) ?: '/site/theme2/demo/images/prime_minister1.png',
            'banner_custom' => filled($this->site->get('t2_banner')),
            'hotline_url' => WebUploads::url($this->site->get('t2_hotline') ?: null) ?: '/site/theme2/hotline1.jpg',
            'hotline_custom' => filled($this->site->get('t2_hotline')),
            't2_hotline_title' => $value('t2_hotline_title', 'জরুরি হটলাইন'),
            'anthem_url' => WebUploads::url($this->site->get('t2_anthem') ?: null),
            't2_anthem_label' => $value('t2_anthem_label', 'জাতীয় সংগীত'),
            't2_about_title' => $value('t2_about_title', (string) ($about['title'] ?? '')),
            't2_about_body' => $value('t2_about_body', (string) ($about['body'] ?? '')),
            'about_image_url' => WebUploads::url($this->site->get('t2_about_image') ?: null) ?: ($about['image'] ?? ''),
            'about_image_custom' => filled($this->site->get('t2_about_image')),
        ];
        foreach (self::BOX_TITLES as $number => $title) {
            $values['t2_box_'.$number.'_title'] = $value('t2_box_'.$number.'_title', $title);
        }

        return Inertia::render('Admin/Website/ThemeTwo', [
            'values' => $values,
            'boxes' => array_keys(self::BOX_TITLES),
        ]);
    }

    public function updateThemeTwo(Request $request): RedirectResponse
    {
        $data = $request->validate([
            't2_name' => ['nullable', 'string', 'max:190'],
            't2_address' => ['nullable', 'string', 'max:300'],
            't2_map' => ['nullable', 'string', 'max:2000'],
            't2_phone' => ['nullable', 'string', 'max:40'],
            't2_email' => ['nullable', 'string', 'max:160'],
            't2_tagline' => ['nullable', 'string', 'max:180'],
            't2_hero_title' => ['nullable', 'string', 'max:180'],
            't2_hero_text' => ['nullable', 'string', 'max:500'],
            't2_primary' => ['nullable', 'regex:/^#[0-9a-fA-F]{3,8}$/'],
            't2_accent' => ['nullable', 'regex:/^#[0-9a-fA-F]{3,8}$/'],
            't2_logo' => ['nullable', 'image', 'max:5120'],
            't2_banner' => ['nullable', 'image', 'max:5120'],
            't2_hotline' => ['nullable', 'image', 'max:5120'],
            't2_hotline_title' => ['nullable', 'string', 'max:80'],
            't2_anthem' => ['nullable', 'file', 'mimes:mp3,mpeg,wav,ogg', 'max:10240'],
            't2_anthem_label' => ['nullable', 'string', 'max:80'],
            't2_about_title' => ['nullable', 'string', 'max:190'],
            't2_about_body' => ['nullable', 'string', 'max:60000'],
            't2_about_image' => ['nullable', 'image', 'max:5120'],
            'remove_about_image' => ['nullable', 'boolean'],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_banner' => ['nullable', 'boolean'],
            'remove_hotline' => ['nullable', 'boolean'],
            'remove_anthem' => ['nullable', 'boolean'],
        ]);
        foreach (array_keys(self::BOX_TITLES) as $number) {
            $data['t2_box_'.$number.'_title'] = mb_substr(trim((string) $request->input('t2_box_'.$number.'_title')), 0, 120);
        }

        $values = [
            't2_name' => trim((string) ($data['t2_name'] ?? '')),
            't2_address' => trim((string) ($data['t2_address'] ?? '')),
            't2_map' => trim((string) ($data['t2_map'] ?? '')),
            't2_phone' => trim((string) ($data['t2_phone'] ?? '')),
            't2_email' => trim((string) ($data['t2_email'] ?? '')),
            't2_tagline' => trim((string) ($data['t2_tagline'] ?? '')),
            't2_hero_title' => trim((string) ($data['t2_hero_title'] ?? '')),
            't2_hero_text' => trim((string) ($data['t2_hero_text'] ?? '')),
            't2_primary' => $data['t2_primary'] ?? '#3a6351',
            't2_accent' => $data['t2_accent'] ?? '#e48257',
            't2_show_slider' => $request->boolean('t2_show_slider') ? '1' : '0',
            't2_show_events' => $request->boolean('t2_show_events') ? '1' : '0',
            't2_show_teachers' => $request->boolean('t2_show_teachers') ? '1' : '0',
            't2_show_messages' => $request->boolean('t2_show_messages') ? '1' : '0',
            't2_anthem_label' => trim((string) ($data['t2_anthem_label'] ?? '')),
            't2_hotline_title' => trim((string) ($data['t2_hotline_title'] ?? '')),
            't2_about_title' => trim((string) ($data['t2_about_title'] ?? '')),
            't2_about_body' => (string) ($data['t2_about_body'] ?? ''),
        ];
        if ($request->boolean('remove_anthem')) {
            WebUploads::delete($this->site->get('t2_anthem'));
            $values['t2_anthem'] = '';
        }
        if ($request->hasFile('t2_anthem')) {
            WebUploads::delete($this->site->get('t2_anthem'));
            $values['t2_anthem'] = WebUploads::store($request->file('t2_anthem'), 'theme2', false);
        }
        foreach (array_keys(self::BOX_TITLES) as $number) {
            $values['t2_box_'.$number.'_title'] = $data['t2_box_'.$number.'_title'];
        }

        foreach (['logo' => 't2_logo', 'banner' => 't2_banner', 'hotline' => 't2_hotline', 'about_image' => 't2_about_image'] as $name => $key) {
            if ($request->boolean('remove_'.$name)) {
                WebUploads::delete($this->site->get($key));
                $values[$key] = '';
            }
            if ($request->hasFile($key)) {
                WebUploads::delete($this->site->get($key));
                $values[$key] = WebUploads::store($request->file($key), 'theme2', true);
            }
        }

        $this->site->set($values);
        Activity::record($request->user()->id, 'website.theme2', 'Updated design 2 settings');

        return back()->with('success', 'থিম ২ সেটিং সেভ হয়েছে।');
    }

    public function themeThree(WebsiteSettings $web): Response
    {
        $pick = function (string $key, string $fallback) {
            $stored = $this->site->get($key);

            return $stored === null || $stored === '' ? $fallback : (string) $stored;
        };

        return Inertia::render('Admin/Website/ThemeThree', [
            'values' => [
                't3_name' => $pick('t3_name', $web->schoolName()),
                't3_eiin' => $pick('t3_eiin', $web->get('web_eiin')),
                't3_college_code' => $pick('t3_college_code', $web->get('web_college_code')),
                't3_address' => $pick('t3_address', $web->get('web_address')),
                't3_phone' => $pick('t3_phone', $web->get('web_phone')),
                't3_email' => $pick('t3_email', $web->get('web_email')),
                't3_title_events' => $pick('t3_title_events', $web->get('web_title_events') ?: 'ইভেন্ট সমূহ'),
                't3_title_important_links' => $pick('t3_title_important_links', $web->get('web_title_important_links') ?: 'গুরুত্বপূর্ণ লিঙ্ক'),
                't3_youtube_title' => $pick('t3_youtube_title', $web->get('web_youtube_title')),
                't3_youtube_url' => $pick('t3_youtube_url', $web->get('web_youtube_url')),
                't3_youtube_video' => $pick('t3_youtube_video', $web->get('web_youtube_video')),
                't3_youtube_button' => $pick('t3_youtube_button', $web->get('web_youtube_button')),
                't3_youtube_visit' => $pick('t3_youtube_visit', 'আমাদের চ্যানেল ভিজিট করুন'),
                't3_footer_menu1_title' => $pick('t3_footer_menu1_title', $web->get('web_footer_menu1_title')),
                't3_footer_menu2_title' => $pick('t3_footer_menu2_title', $web->get('web_footer_menu2_title')),
                't3_footer_contact_title' => $pick('t3_footer_contact_title', $web->get('web_footer_contact_title')),
                't3_intro_title' => $pick('t3_intro_title', ''),
                't3_intro_body' => $pick('t3_intro_body', ''),
                'intro_image_url' => WebUploads::url($this->site->get('t3_intro_image') ?: null),
                'donate_banner_url' => WebUploads::url($this->site->get('t3_donate_banner') ?: null),
                't3_show_ticker' => $pick('t3_show_ticker', $web->get('web_show_ticker')) === '1',
                't3_show_slider' => $pick('t3_show_slider', $web->get('web_show_slider')) === '1',
                't3_show_messages' => $pick('t3_show_messages', $web->get('web_show_messages')) === '1',
                't3_show_events' => $pick('t3_show_events', $web->get('web_show_events')) === '1',
                't3_show_youtube' => $pick('t3_show_youtube', $web->get('web_show_youtube')) === '1',
                't3_show_logins' => $pick('t3_show_logins', $web->get('web_show_logins')) === '1',
                'logo_url' => WebUploads::url($this->site->get('t3_logo') ?: null) ?: $this->site->url($this->site->get('favicon')),
                'logo_custom' => filled($this->site->get('t3_logo')),
            ],
        ]);
    }

    public function updateThemeThree(Request $request): RedirectResponse
    {
        $data = $request->validate([
            't3_name' => ['nullable', 'string', 'max:190'],
            't3_eiin' => ['nullable', 'string', 'max:80'],
            't3_college_code' => ['nullable', 'string', 'max:80'],
            't3_address' => ['nullable', 'string', 'max:300'],
            't3_phone' => ['nullable', 'string', 'max:40'],
            't3_email' => ['nullable', 'string', 'max:160'],
            't3_title_events' => ['nullable', 'string', 'max:120'],
            't3_title_important_links' => ['nullable', 'string', 'max:120'],
            't3_youtube_title' => ['nullable', 'string', 'max:120'],
            't3_youtube_url' => ['nullable', 'string', 'max:300'],
            't3_youtube_video' => ['nullable', 'string', 'max:300'],
            't3_youtube_button' => ['nullable', 'string', 'max:80'],
            't3_youtube_visit' => ['nullable', 'string', 'max:80'],
            't3_footer_menu1_title' => ['nullable', 'string', 'max:120'],
            't3_footer_menu2_title' => ['nullable', 'string', 'max:120'],
            't3_footer_contact_title' => ['nullable', 'string', 'max:120'],
            't3_intro_title' => ['nullable', 'string', 'max:190'],
            't3_intro_body' => ['nullable', 'string', 'max:5000'],
            't3_intro_image' => ['nullable', 'image', 'max:5120'],
            't3_donate_banner' => ['nullable', 'image', 'max:5120'],
            't3_logo' => ['nullable', 'image', 'max:5120'],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_intro_image' => ['nullable', 'boolean'],
            'remove_donate_banner' => ['nullable', 'boolean'],
        ]);

        $values = [];
        foreach ([
            't3_name', 't3_eiin', 't3_college_code', 't3_address', 't3_phone', 't3_email',
            't3_title_events', 't3_title_important_links', 't3_youtube_title', 't3_youtube_url',
            't3_youtube_video', 't3_youtube_button', 't3_youtube_visit', 't3_footer_menu1_title', 't3_footer_menu2_title',
            't3_footer_contact_title', 't3_intro_title', 't3_intro_body',
        ] as $key) {
            $values[$key] = trim((string) ($data[$key] ?? ''));
        }
        foreach (['t3_show_ticker', 't3_show_slider', 't3_show_messages', 't3_show_events', 't3_show_youtube', 't3_show_logins'] as $key) {
            $values[$key] = $request->boolean($key) ? '1' : '0';
        }
        if ($request->boolean('remove_logo')) {
            WebUploads::delete($this->site->get('t3_logo'));
            $values['t3_logo'] = '';
        }
        if ($request->hasFile('t3_logo')) {
            WebUploads::delete($this->site->get('t3_logo'));
            $values['t3_logo'] = WebUploads::store($request->file('t3_logo'), 'theme3', true);
        }
        if ($request->boolean('remove_intro_image')) {
            WebUploads::delete($this->site->get('t3_intro_image'));
            WebUploads::delete($this->site->get('web_intro_image'));
            $values['t3_intro_image'] = '';
            $values['web_intro_image'] = '';
        }
        if ($request->hasFile('t3_intro_image')) {
            WebUploads::delete($this->site->get('t3_intro_image'));
            WebUploads::delete($this->site->get('web_intro_image'));
            $path = WebUploads::store($request->file('t3_intro_image'), 'theme3', true);
            $values['t3_intro_image'] = $path;
            $values['web_intro_image'] = $path;
        }
        // Keep shared Website settings intro in sync for Theme 1 + Theme 3.
        $values['web_intro_title'] = $values['t3_intro_title'] ?? '';
        $values['web_intro_body'] = $values['t3_intro_body'] ?? '';
        if ($request->boolean('remove_donate_banner')) {
            WebUploads::delete($this->site->get('t3_donate_banner'));
            $values['t3_donate_banner'] = '';
        }
        if ($request->hasFile('t3_donate_banner')) {
            WebUploads::delete($this->site->get('t3_donate_banner'));
            $values['t3_donate_banner'] = WebUploads::store($request->file('t3_donate_banner'), 'theme3', true);
        }

        $this->site->set($values);
        Activity::record($request->user()->id, 'website.theme3', 'Updated design 3 settings');

        return back()->with('success', 'থিম ৩ সেটিং সেভ হয়েছে।');
    }

    public function themeFour(): Response
    {
        $value = fn (string $key, string $default = '') => ($stored = $this->site->get($key)) === null || $stored === '' ? $default : (string) $stored;
        $demo = Theme4Demo::all();

        $values = [
            't4_name' => $value('t4_name', $demo['name']),
            't4_address' => $value('t4_address', $demo['address']),
            't4_phone' => $value('t4_phone', $demo['phone']),
            't4_email' => $value('t4_email', $demo['email']),
            't4_eiin' => $value('t4_eiin', $demo['eiin'] ?? ''),
            't4_college_code' => $value('t4_college_code', $demo['college_code'] ?? ''),
            't4_primary' => $value('t4_primary', $demo['primary']),
            't4_accent' => $value('t4_accent', $demo['accent']),
            't4_show_slider' => $value('t4_show_slider', '1') === '1',
            't4_show_teachers' => $value('t4_show_teachers', '1') === '1',
            't4_show_messages' => $value('t4_show_messages', '1') === '1',
            't4_show_gallery' => $value('t4_show_gallery', '1') === '1',
            't4_show_videos' => $value('t4_show_videos', '1') === '1',
            'logo_url' => WebUploads::url($this->site->get('t4_logo') ?: null) ?: $demo['logo'],
            'logo_custom' => filled($this->site->get('t4_logo')),
            'mobile_logo_url' => WebUploads::url($this->site->get('t4_mobile_logo') ?: null) ?: $demo['mobile_logo'],
            'mobile_logo_custom' => filled($this->site->get('t4_mobile_logo')),
            'promo_url' => WebUploads::url($this->site->get('t4_promo') ?: null),
            't4_ticker_title' => $value('t4_ticker_title', $demo['ticker_title']),
            't4_about_title' => $value('t4_about_title', $demo['about_title']),
            't4_about_body' => $value('t4_about_body', $demo['about_body']),
            't4_about_url' => $value('t4_about_url', $demo['about_url']),
            'about_image_url' => WebUploads::url($this->site->get('t4_about_image') ?: null) ?: $demo['about_image'],
            'about_image_custom' => filled($this->site->get('t4_about_image')),
            't4_footer_note' => $value('t4_footer_note', $demo['footer_note']),
            't4_footer_name' => $value('t4_footer_name', $demo['footer_name']),
            't4_footer_url' => $value('t4_footer_url', $demo['footer_url']),
            't4_copyright' => $value('t4_copyright', $demo['copyright']),
            't4_title_teachers' => $value('t4_title_teachers', 'Our Teacher'),
            't4_title_videos' => $value('t4_title_videos', 'Video Gallery'),
            't4_title_photos' => $value('t4_title_photos', 'Notice'),
            't4_title_important' => $value('t4_title_important', 'গুরুত্বপূর্ণ লিংক'),
            't4_title_official' => $value('t4_title_official', 'অফিসিয়াল লিংক'),
            't4_title_notices' => $value('t4_title_notices', 'নোটিশ বোর্ড'),
            't4_footer_menu1_title' => $value('t4_footer_menu1_title', 'ফুটার মেনু'),
            't4_footer_menu2_title' => $value('t4_footer_menu2_title', 'ফুটার মেনু'),
            't4_footer_contact_title' => $value('t4_footer_contact_title', 'যোগাযোগের ঠিকানা'),
            't4_facebook_url' => $value('t4_facebook_url', ''),
        ];
        foreach (self::T4_BOX_TITLES as $number => $title) {
            $values['t4_box_'.$number.'_title'] = $value('t4_box_'.$number.'_title', $title);
        }

        return Inertia::render('Admin/Website/ThemeFour', [
            'values' => $values,
            'boxes' => array_keys(self::T4_BOX_TITLES),
        ]);
    }

    public function updateThemeFour(Request $request): RedirectResponse
    {
        $data = $request->validate([
            't4_name' => ['nullable', 'string', 'max:190'],
            't4_address' => ['nullable', 'string', 'max:300'],
            't4_phone' => ['nullable', 'string', 'max:40'],
            't4_email' => ['nullable', 'string', 'max:160'],
            't4_eiin' => ['nullable', 'string', 'max:80'],
            't4_college_code' => ['nullable', 'string', 'max:80'],
            't4_primary' => ['nullable', 'regex:/^#[0-9a-fA-F]{3,8}$/'],
            't4_accent' => ['nullable', 'regex:/^#[0-9a-fA-F]{3,8}$/'],
            't4_logo' => ['nullable', 'image', 'max:5120'],
            't4_mobile_logo' => ['nullable', 'image', 'max:5120'],
            't4_promo' => ['nullable', 'image', 'max:5120'],
            't4_ticker_title' => ['nullable', 'string', 'max:80'],
            't4_about_title' => ['nullable', 'string', 'max:190'],
            't4_about_body' => ['nullable', 'string', 'max:60000'],
            't4_about_url' => ['nullable', 'string', 'max:500'],
            't4_about_image' => ['nullable', 'image', 'max:5120'],
            't4_footer_note' => ['nullable', 'string', 'max:190'],
            't4_footer_name' => ['nullable', 'string', 'max:190'],
            't4_footer_url' => ['nullable', 'string', 'max:500'],
            't4_copyright' => ['nullable', 'string', 'max:300'],
            't4_title_teachers' => ['nullable', 'string', 'max:120'],
            't4_title_videos' => ['nullable', 'string', 'max:120'],
            't4_title_photos' => ['nullable', 'string', 'max:120'],
            't4_title_important' => ['nullable', 'string', 'max:120'],
            't4_title_official' => ['nullable', 'string', 'max:120'],
            't4_title_notices' => ['nullable', 'string', 'max:120'],
            't4_footer_menu1_title' => ['nullable', 'string', 'max:120'],
            't4_footer_menu2_title' => ['nullable', 'string', 'max:120'],
            't4_footer_contact_title' => ['nullable', 'string', 'max:120'],
            't4_facebook_url' => ['nullable', 'string', 'max:500'],
            'remove_about_image' => ['nullable', 'boolean'],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_mobile_logo' => ['nullable', 'boolean'],
            'remove_promo' => ['nullable', 'boolean'],
        ]);
        foreach (array_keys(self::T4_BOX_TITLES) as $number) {
            $data['t4_box_'.$number.'_title'] = mb_substr(trim((string) $request->input('t4_box_'.$number.'_title')), 0, 120);
        }

        $values = [
            't4_name' => trim((string) ($data['t4_name'] ?? '')),
            't4_address' => trim((string) ($data['t4_address'] ?? '')),
            't4_phone' => trim((string) ($data['t4_phone'] ?? '')),
            't4_email' => trim((string) ($data['t4_email'] ?? '')),
            't4_eiin' => trim((string) ($data['t4_eiin'] ?? '')),
            't4_college_code' => trim((string) ($data['t4_college_code'] ?? '')),
            't4_primary' => $data['t4_primary'] ?? '#051939',
            't4_accent' => $data['t4_accent'] ?? '#800505',
            't4_show_slider' => $request->boolean('t4_show_slider') ? '1' : '0',
            't4_show_teachers' => $request->boolean('t4_show_teachers') ? '1' : '0',
            't4_show_messages' => $request->boolean('t4_show_messages') ? '1' : '0',
            't4_show_gallery' => $request->boolean('t4_show_gallery') ? '1' : '0',
            't4_show_videos' => $request->boolean('t4_show_videos') ? '1' : '0',
            't4_ticker_title' => trim((string) ($data['t4_ticker_title'] ?? '')),
            't4_about_title' => trim((string) ($data['t4_about_title'] ?? '')),
            't4_about_body' => (string) ($data['t4_about_body'] ?? ''),
            't4_about_url' => trim((string) ($data['t4_about_url'] ?? '')),
            't4_footer_note' => trim((string) ($data['t4_footer_note'] ?? '')),
            't4_footer_name' => trim((string) ($data['t4_footer_name'] ?? '')),
            't4_footer_url' => trim((string) ($data['t4_footer_url'] ?? '')),
            't4_copyright' => trim((string) ($data['t4_copyright'] ?? '')),
            't4_title_teachers' => trim((string) ($data['t4_title_teachers'] ?? '')),
            't4_title_videos' => trim((string) ($data['t4_title_videos'] ?? '')),
            't4_title_photos' => trim((string) ($data['t4_title_photos'] ?? '')),
            't4_title_important' => trim((string) ($data['t4_title_important'] ?? '')),
            't4_title_official' => trim((string) ($data['t4_title_official'] ?? '')),
            't4_title_notices' => trim((string) ($data['t4_title_notices'] ?? '')),
            't4_footer_menu1_title' => trim((string) ($data['t4_footer_menu1_title'] ?? '')),
            't4_footer_menu2_title' => trim((string) ($data['t4_footer_menu2_title'] ?? '')),
            't4_footer_contact_title' => trim((string) ($data['t4_footer_contact_title'] ?? '')),
            't4_facebook_url' => trim((string) ($data['t4_facebook_url'] ?? '')),
        ];
        foreach (array_keys(self::T4_BOX_TITLES) as $number) {
            $values['t4_box_'.$number.'_title'] = $data['t4_box_'.$number.'_title'];
        }

        foreach (['logo' => 't4_logo', 'mobile_logo' => 't4_mobile_logo', 'promo' => 't4_promo', 'about_image' => 't4_about_image'] as $name => $key) {
            if ($request->boolean('remove_'.$name)) {
                WebUploads::delete($this->site->get($key));
                $values[$key] = '';
            }
            if ($request->hasFile($key)) {
                WebUploads::delete($this->site->get($key));
                $values[$key] = WebUploads::store($request->file($key), 'theme4', true);
            }
        }

        $this->site->set($values);
        Activity::record($request->user()->id, 'website.theme4', 'Updated design 4 settings');

        return back()->with('success', 'থিম ৪ সেটিং সেভ হয়েছে।');
    }
}
