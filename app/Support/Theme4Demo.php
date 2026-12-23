<?php

namespace App\Support;

/** Sample content from school2 Elite Design for Theme 4. */
class Theme4Demo
{
    private const BASE = '/site/theme4/demo';

    public static function all(): array
    {
        return [
            'name' => 'ফাকল পুলিশ লাইন্স স্কুল অ্যান্ড কলেজ',
            'address' => 'হাউজঃ মুন্সি বাড়ি, নয়ার হাট স্কুল সংলগ্ন, বড়বাড়ি, লালমনির হাট',
            'phone' => '০১৮৪৯৮৩২১৭৮',
            'email' => 'info@creativedesign.com.bd',
            'eiin' => '১৩১০১৫',
            'college_code' => '৭২৫৮',
            'logo' => self::BASE.'/images/main_logo1.jpg',
            'mobile_logo' => self::BASE.'/images/mobile_logo1.png',
            'primary' => '#051939',
            'accent' => '#800505',
            'ticker_title' => 'জরুরী ঘোষণা',
            'about_title' => 'প্রতিষ্ঠানের ইতিহাস',
            'about_body' => 'শিক্ষার্থীদের সুশিক্ষার শিক্ষিত করার লক্ষ্যে খ্রিস্টাব্দ থেকে ফাকল পুলিশ লাইন স্কুল এন্ড কলেজ লালমনিরহাট প্রতিষ্ঠানটি পাঠদান করে আসছে। ফাগল পুলিশ লাইন স্কুল এন্ড কলেজ লালমনিরহাট প্রতিষ্ঠানটি প্রতিষ্ঠার পেছনের মূল উদ্দেশ্য ভবিষ্যতের চ্যালেঞ্জ মোকাবেলা করা সর্বশেষ জ্ঞান তথ্য যোগাযোগ দক্ষতা এবং বাংলাদেশের সাংস্কৃতিক ঐতিহ্যের সংবিধান সহ একটি দৃষ্টিভঙ্গি সম্পর্কে শিক্ষা.....',
            'about_image' => self::BASE.'/home/wellcome1.jpg',
            'about_url' => '/demo/about',
            'footer_note' => 'সকল কারিগরি সহযোগিতায়',
            'footer_name' => 'সুরক্ষা আইটি',
            'footer_url' => 'https://surokkhait.com',
            'copyright' => '© {year} {school}. সর্বস্বত্ব সংরক্ষিত।',
            'sliders' => [
                ['image' => self::BASE.'/slider/home-slider-1735579176.jpg', 'caption' => 'ফাকল পুলিশ লাইন্স স্কুল অ্যান্ড কলেজ'],
                ['image' => self::BASE.'/slider/home-slider-1735579541.jpg', 'caption' => 'সুবিশাল আধুনিক কম্পিউটার ল্যাব'],
                ['image' => self::BASE.'/slider/home-slider-1735579608.jpg', 'caption' => 'সুবিশাল বইয়ের লাইব্রেরী (হরেক রকম বইয়ের সমাহার)'],
            ],
            'tickers' => [[
                'title' => 'আমাদের ওয়েব সাইটের সার্বিক উন্নয়ন এর কাজ চলছে। কাজ চলাকালীন অবস্থায়, আপনাদের সাময়িকভাবে কিছুটা অসুবিধা হতে পারে। এর জন্য আমরা আন্তরিকভাবে দুঃখিত। আমাদের সাথে থাকার জন্য ধন্যবাদ।',
                'url' => '/notice',
            ]],
            'messages' => [
                [
                    'heading' => 'সভাপতির বানী',
                    'name' => 'মোঃ আব্দুর রশিদ',
                    'role' => 'সভাপতি',
                    'photo' => self::BASE.'/images/sovapoti_images1.jpg',
                    'excerpt' => 'বাংলাদেশের শিক্ষা ব্যবস্থার একটি পূর্ণাঙ্গ ধারা মাদরাসা শিক্ষা। সাধারণ শিক্ষার পাশপাশি সমান্তরালভাবে এটি বয়ে চলেছে দীর্ঘদিন ধরে...',
                    'url' => '/demo/president',
                ],
                [
                    'heading' => 'প্রিন্সিপালের বানী',
                    'name' => 'মোঃ আবু সাইদ',
                    'role' => 'প্রিন্সিপাল',
                    'photo' => self::BASE.'/images/principal_images1.jpg',
                    'excerpt' => 'বাংলাদেশের শিক্ষা ব্যবস্থার একটি পূর্ণাঙ্গ ধারা মাদরাসা শিক্ষা। সাধারণ শিক্ষার পাশপাশি সমান্তরালভাবে এটি বয়ে চলেছে দীর্ঘদিন ধরে...',
                    'url' => '/demo/principal',
                ],
            ],
            'menu' => [
                ['title' => 'হোম', 'url' => '/', 'children' => []],
                ['title' => 'প্রতিষ্ঠানের ইতিহাস', 'url' => '/demo/about', 'children' => []],
                ['title' => 'শিক্ষক', 'url' => '/teachers', 'children' => []],
                ['title' => 'অনলাইন এডমিশন', 'url' => '/apply', 'children' => []],
                ['title' => 'ফটো গ্যালারী', 'url' => '/photo-gallery', 'children' => []],
                ['title' => 'ভিডিও গ্যালারী', 'url' => '/video-gallery', 'children' => []],
                ['title' => 'নোটিশ', 'url' => '/notice', 'children' => []],
                ['title' => 'একাডেমিক তথ্য', 'url' => '#', 'children' => [
                    ['title' => 'এডমিট কার্ড', 'url' => '/admit-card'],
                    ['title' => 'পরীক্ষার রেজাল্ট', 'url' => '/results/public'],
                    ['title' => 'সার্টিফিকেট', 'url' => '/certificate'],
                ]],
                ['title' => 'যোগাযোগ', 'url' => '/contact', 'children' => []],
                ['title' => 'লগইন', 'url' => '#', 'children' => [
                    ['title' => 'শিক্ষক লগ-ইন', 'url' => '/login'],
                    ['title' => 'স্টাফ লগ-ইন', 'url' => '/login'],
                    ['title' => 'শিক্ষার্থী লগ-ইন', 'url' => '/student-login'],
                    ['title' => 'অভিভাবক লগ-ইন', 'url' => '/student-login'],
                ]],
            ],
            'photos' => [
                ['image' => self::BASE.'/gallery/gallery-1735634671.jpg', 'title' => 'গ্যালারি ১'],
                ['image' => self::BASE.'/gallery/gallery-1735635388.jpg', 'title' => 'গ্যালারি ২'],
                ['image' => self::BASE.'/gallery/gallery-1735760481.jpg', 'title' => 'গ্যালারি ৩'],
                ['image' => self::BASE.'/gallery/gallery-1735760640.jpg', 'title' => 'গ্যালারি ৪'],
            ],
            'videos' => [
                ['title' => 'ভিডিও ১', 'embed' => 'https://www.youtube.com/embed/9sFU2YiDdHw'],
                ['title' => 'ভিডিও ২', 'embed' => 'https://www.youtube.com/embed/xbTn-DRfgFE'],
            ],
            'important' => [
                ['title' => 'শিক্ষা মন্ত্রনালয়', 'url' => 'http://www.moedu.gov.bd/'],
                ['title' => 'মাধ্যমিক ও উচ্চমাধ্যমিক শিক্ষা বোর্ড', 'url' => 'https://www.dhakaeducationboard.gov.bd/site/'],
                ['title' => 'মাধ্যমিক ও উচ্চশিক্ষা অধিদপ্তর', 'url' => 'https://www.dshe.gov.bd/'],
                ['title' => 'জাতীয় বিশ্ববিদ্যালয়', 'url' => 'https://www.nu.ac.bd/'],
            ],
            'sidebar' => [
                ['title' => 'পরীক্ষার ফলাফল', 'url' => '/results/public'],
                ['title' => 'নোটিশ', 'url' => '/notice'],
                ['title' => 'প্রতিষ্ঠানের ইতিহাস', 'url' => '/demo/about'],
                ['title' => 'ফটো গ্যালারী', 'url' => '/photo-gallery'],
                ['title' => 'ভিডিও গ্যালারী', 'url' => '/video-gallery'],
            ],
        ];
    }
}
