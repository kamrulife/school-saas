<?php

namespace App\Services;

/** Marketing site copy for the SaaS frontend. Stored as JSON in platform settings. */
class SaasContent
{
    public const KEY = 'saas_frontend';

    /** @return array<string, mixed> */
    public static function defaults(): array
    {
        return [
            'brand_name' => 'স্কুল সফটওয়্যার',
            'brand_tagline' => 'School Management',
            'logo_url' => '',
            'favicon_url' => '',
            'apk_path' => '',
            'apk_name' => '',
            'apk_size' => '0',
            'apk_updated_at' => '',
            'login_label' => 'লগইন',
            'login_href' => '/platform/login',
            'register_label' => 'রেজিস্ট্রেশন',
            'register_href' => '/checkout',
            'nav' => [
                ['label' => 'হোম', 'href' => '/'],
                ['label' => 'ফিচার', 'href' => '/features'],
                ['label' => 'ডেমো', 'href' => '/#demos'],
                ['label' => 'মডিউল', 'href' => '/#modules'],
                ['label' => 'প্রাইসিং', 'href' => '/pricing'],
                ['label' => 'FAQ', 'href' => '/#faq'],
                ['label' => 'যোগাযোগ', 'href' => '/saas/contact'],
            ],
            'hero_badge' => 'সম্পূর্ণ স্কুল ম্যানেজমেন্ট সলিউশন',
            'hero_title' => 'এক সফটওয়্যারে স্কুলের সব কাজ',
            'hero_text' => 'ভর্তি, ক্লাস রুটিন, পরীক্ষা, ফি, হাজিরা, এসএমএস ও স্কুল ওয়েবসাইট — সব একসাথে।',
            'hero_primary_label' => 'ফ্রি ট্রায়াল শুরু করুন',
            'hero_primary_href' => '/checkout',
            'hero_secondary_label' => 'ডেমো দেখুন',
            'hero_secondary_href' => '/#demos',
            'hero_image_url' => '/site/images/saas-hero-school.png',
            'hero_image_enabled' => true,
            'landing_video_url' => '',
            'landing_video_file_url' => '',
            'landing_video_enabled' => false,
            'hero_cards' => [
                ['title' => 'ড্যাশবোর্ড', 'text' => 'আজকের হাজিরা ৯৬%'],
                ['title' => 'ফি', 'text' => '৳ ১,২৪,৫০০'],
                ['title' => 'নোটিশ', 'text' => 'পরীক্ষার রুটিন প্রকাশ'],
            ],
            'features_eyebrow' => 'কেন আমাদের সফটওয়্যার',
            'features_title' => 'স্কুল চালাতে যা লাগে, সব আছে',
            'features' => [
                ['title' => 'ভর্তি ব্যবস্থাপনা', 'text' => 'অনলাইন আবেদন, ভর্তি ফি ও শিক্ষার্থী প্রোফাইল'],
                ['title' => 'ফি কালেকশন', 'text' => 'ইনভয়েস, বকেয়া, রসিদ ও অনলাইন পেমেন্ট'],
                ['title' => 'হাজিরা', 'text' => 'শিক্ষার্থী ও স্টাফ হাজিরা এক ড্যাশবোর্ডে'],
                ['title' => 'পরীক্ষা ও ফল', 'text' => 'রুটিন, নম্বর, মার্কশিট ও রেজাল্ট শিট'],
                ['title' => 'এসএমএস নোটিশ', 'text' => 'অভিভাবককে তাৎক্ষণিক বার্তা'],
                ['title' => 'রিপোর্ট', 'text' => 'দৈনিক, মাসিক আয়-ব্যয় ও একাডেমিক রিপোর্ট'],
            ],
            'modules_eyebrow' => 'মডিউল',
            'modules_title' => 'প্রয়োজনীয় সব মডিউল এক জায়গায়',
            'modules' => ['শিক্ষার্থী', 'শিক্ষক', 'ক্লাস', 'সেকশন', 'বিষয়', 'রুটিন', 'পরীক্ষা', 'ফলাফল', 'ফি', 'লাইব্রেরি', 'হাজিরা', 'ওয়েবসাইট', 'এসএমএস', 'হোমওয়ার্ক', 'অ্যাডমিট কার্ড', 'সার্টিফিকেট'],
            'steps_eyebrow' => 'কীভাবে শুরু করবেন',
            'steps_title' => 'তিন ধাপে স্কুল অনলাইন',
            'steps' => [
                ['num' => '০১', 'title' => 'প্যাকেজ বেছে নিন', 'text' => 'আপনার স্কুলের আকার অনুযায়ী প্ল্যান সিলেক্ট করুন।'],
                ['num' => '০২', 'title' => 'রেজিস্ট্রেশন', 'text' => 'স্কুলের নাম, ইমেইল ও পেমেন্ট দিয়ে অ্যাকাউন্ট খুলুন।'],
                ['num' => '০৩', 'title' => 'প্যানেল চালু', 'text' => 'অ্যাডমিন, ওয়েবসাইট ও শিক্ষার্থী পোর্টাল সাথে সাথে পাবেন।'],
            ],
            'demos_eyebrow' => 'ওয়েবসাইট ডেমো',
            'demos_title' => 'চারটি ডিজাইন লাইভ দেখুন',
            'demos_preview_label' => 'প্রিভিউ',
            'demos' => [
                [
                    'theme' => '1',
                    'title' => 'ডিজাইন ১',
                    'text' => 'ক্যাম্পাস স্টাইল ফ্রন্টএন্ড।',
                    'image' => '/site/images/theme-previews/design-1.png',
                    'href' => '/demo/1',
                ],
                [
                    'theme' => '2',
                    'title' => 'ডিজাইন ২',
                    'text' => 'আলাদা হেডার, হিরো ও কার্ড লেআউট।',
                    'image' => '/site/images/theme-previews/design-2.png',
                    'href' => '/demo/2',
                ],
                [
                    'theme' => '3',
                    'title' => 'ডিজাইন ৩',
                    'text' => 'শিক্ষালয় ডিজাইন।',
                    'image' => '/site/images/theme-previews/design-3.png',
                    'href' => '/demo/3',
                ],
                [
                    'theme' => '4',
                    'title' => 'ডিজাইন ৪',
                    'text' => 'Elite Design — আলাদা মেনু ও স্লাইডার।',
                    'image' => '/site/images/theme-previews/design-4.png',
                    'href' => '/demo/4',
                ],
            ],
            'pricing_eyebrow' => 'প্রাইসিং',
            'pricing_title' => 'আপনার স্কুলের জন্য প্যাকেজ',
            'pricing_page_title' => 'প্যাকেজ ও মূল্য',
            'pricing_page_text' => 'অনলাইন পেমেন্ট বা ম্যানুয়াল পেমেন্ট — নিশ্চিত হলে আপনার স্কুল তৈরি হবে।',
            'pricing_empty' => 'প্যাকেজ শীঘ্রই যোগ হবে।',
            'pricing_more_label' => 'সব প্যাকেজ দেখুন →',
            'buy_label' => 'কিনুন',
            'faq_eyebrow' => 'FAQ',
            'faq_title' => 'সাধারণ প্রশ্ন',
            'faqs' => [
                ['q' => 'কত দ্রুত স্কুল চালু হয়?', 'a' => 'পেমেন্ট নিশ্চিত হলে স্কুল অ্যাডমিন ও ওয়েবসাইট তৈরি হয়ে যায়।'],
                ['q' => 'নিজের ডোমেইন ব্যবহার করা যাবে?', 'a' => 'হ্যাঁ, Settings থেকে কাস্টম ডোমেইন যুক্ত ও ভেরিফাই করা যায়।'],
                ['q' => 'ডেমো দেখা যাবে?', 'a' => 'হ্যাঁ — হোমপেজের ডেমো সেকশন থেকে চারটি ওয়েবসাইট ডিজাইন লাইভ দেখা যায়।'],
            ],
            'cta_title' => 'আজই আপনার স্কুল ডিজিটাল করুন',
            'cta_text' => 'রেজিস্ট্রেশন করলে অ্যাডমিন প্যানেল ও স্কুল ওয়েবসাইট পেয়ে যাবেন।',
            'cta_label' => 'রেজিস্ট্রেশন',
            'cta_href' => '/checkout',
            'footer_about' => 'ভর্তি, ফি, হাজিরা, পরীক্ষা, রুটিন ও ওয়েবসাইট — এক প্ল্যাটফর্মে।',
            'footer_email' => 'support@surokkhait.com',
            'footer_phone' => '০১৭০০-০০০০০০',
            'footer_copyright' => '© {year} স্কুল সফটওয়্যার · সর্বস্বত্ব সংরক্ষিত',
            'footer_links' => [
                ['label' => 'ফিচার', 'href' => '/features'],
                ['label' => 'মডিউল', 'href' => '/#modules'],
                ['label' => 'প্রাইসিং', 'href' => '/pricing'],
                ['label' => 'যোগাযোগ', 'href' => '/saas/contact'],
            ],
            'footer_account' => [
                ['label' => 'লগইন', 'href' => '/platform/login'],
                ['label' => 'রেজিস্ট্রেশন', 'href' => '/checkout'],
                ['label' => 'ওয়েবসাইট ডেমো', 'href' => '/#demos'],
            ],
            'contact_title' => 'যোগাযোগ',
            'contact_body' => 'ইমেইল পাঠান অথবা রেজিস্ট্রেশন করে স্কুল চালু করুন।',
            'features_page_title' => 'ফিচার',
            'feature_page_items' => [
                ['title' => 'আলাদা স্কুল', 'text' => 'প্রতিটি ক্রয়ে আলাদা অ্যাডমিন, শিক্ষার্থী ও ওয়েবসাইট তৈরি হয়।'],
                ['title' => 'ওয়েবসাইট থিম', 'text' => 'স্কুল অ্যাডমিন Website মেনু থেকে থিম বদলাতে পারে।'],
                ['title' => 'কাস্টম ডোমেইন', 'text' => 'নিজের ডোমেইন CNAME দিয়ে যুক্ত ও ভেরিফাই করা যায়।'],
                ['title' => 'শিক্ষার্থী পোর্টাল', 'text' => 'অভিভাবক ও শিক্ষার্থী স্কুলের লিংকে লগইন করতে পারে।'],
                ['title' => 'ফি ও পরীক্ষা', 'text' => 'একাডেমিক, ফি, হাজিরা ও পরীক্ষা মডিউল প্রতিটি স্কুলে থাকে।'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    public static function all(): array
    {
        $raw = SettingPlatform::get(self::KEY);
        $saved = is_string($raw) ? json_decode($raw, true) : (is_array($raw) ? $raw : []);
        if (! is_array($saved)) {
            $saved = [];
        }

        $merged = self::merge(self::defaults(), $saved);
        $enabled = filter_var($merged['landing_video_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $merged['landing_video_enabled'] = $enabled;
        $uploadedVideo = trim((string) ($merged['landing_video_file_url'] ?? ''));

        if ($enabled && $uploadedVideo !== '') {
            $merged['landing_video_embed'] = [
                'provider' => 'upload',
                'embed_url' => $uploadedVideo,
                'video_id' => null,
            ];
        } else {
            $merged['landing_video_embed'] = $enabled
                ? VideoUrlParser::parse($merged['landing_video_url'] ?? '')
                : ['provider' => null, 'embed_url' => null, 'video_id' => null];
        }

        return $merged;
    }

    /** @param array<string, mixed> $data */
    public static function save(array $data): void
    {
        SettingPlatform::set([
            self::KEY => json_encode(self::merge(self::defaults(), $data), JSON_UNESCAPED_UNICODE),
        ]);
    }

    /**
     * @param array<string, mixed> $base
     * @param array<string, mixed> $over
     * @return array<string, mixed>
     */
    private static function merge(array $base, array $over): array
    {
        foreach ($base as $key => $value) {
            if (! array_key_exists($key, $over) || $over[$key] === null) {
                continue;
            }
            if (is_array($value) && is_array($over[$key])) {
                $base[$key] = array_is_list($over[$key]) ? array_values($over[$key]) : self::merge($value, $over[$key]);
            } elseif (is_bool($value)) {
                $base[$key] = filter_var($over[$key], FILTER_VALIDATE_BOOLEAN);
            } elseif (! is_array($value)) {
                $base[$key] = is_string($over[$key]) ? $over[$key] : (string) $over[$key];
            }
        }

        return $base;
    }
}
