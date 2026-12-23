<?php

namespace Database\Seeders;

use App\Models\Theme4Link;
use App\Models\Theme4Menu;
use App\Models\Theme4Message;
use App\Models\Theme4Photo;
use App\Models\Theme4Slider;
use App\Models\Theme4Video;
use App\Support\Theme4Demo;
use Illuminate\Database\Seeder;

/** Sample Theme 4 content so Design 4 is not empty on first activate. */
class Theme4DemoSeeder extends Seeder
{
    public function run(): void
    {
        $demo = Theme4Demo::all();

        if (! Theme4Menu::query()->exists()) {
            $position = 0;
            foreach ($demo['menu'] as $item) {
                $parent = Theme4Menu::create([
                    'title' => $item['title'],
                    'url' => $item['url'] ?? '#',
                    'position' => $position++,
                    'is_active' => true,
                ]);
                $childPos = 0;
                foreach ($item['children'] ?? [] as $child) {
                    Theme4Menu::create([
                        'parent_id' => $parent->id,
                        'title' => $child['title'],
                        'url' => $child['url'] ?? '#',
                        'position' => $childPos++,
                        'is_active' => true,
                    ]);
                }
            }
        }

        if (! Theme4Link::query()->exists()) {
            $position = 0;
            foreach ($demo['tickers'] as $ticker) {
                Theme4Link::create([
                    'group' => 'ticker',
                    'title' => $ticker['title'],
                    'url' => $ticker['url'] ?? '/notice',
                    'position' => $position++,
                    'is_active' => true,
                ]);
            }

            foreach (['important', 'sidebar'] as $group) {
                $position = 0;
                foreach ($demo[$group] ?? [] as $link) {
                    Theme4Link::create([
                        'group' => $group,
                        'title' => $link['title'],
                        'url' => $link['url'] ?? '#',
                        'position' => $position++,
                        'is_active' => true,
                    ]);
                }
            }

            $boxGroups = [
                'students_corner' => [
                    ['শিক্ষার্থী লগইন', '/student-login'],
                    ['অভিভাবক লগইন', '/student-login'],
                    ['অনলাইন রেজাল্ট', '/results/public'],
                    ['অনলাইন এডমিশন', '/apply'],
                    ['এডমিট কার্ড', '/admit-card'],
                ],
                'logins' => [
                    ['শিক্ষক লগইন', '/login'],
                    ['স্টাফ লগইন', '/login'],
                    ['শিক্ষক মণ্ডলীদের তালিকা', '/teachers'],
                    ['স্টাফদের তালিকা', '/office-staff'],
                ],
                'services' => [
                    ['এডমিট কার্ড ডাউনলোড', '/admit-card'],
                    ['মার্কশিট ডাউনলোড', '/results/public'],
                    ['সার্টিফিকেট ডাউনলোড', '/certificate'],
                ],
                'corner1' => [
                    ['প্রতিষ্ঠানের ইতিহাস', '/demo/about'],
                    ['পরীক্ষার ফলাফল', '/results/public'],
                    ['নোটিশ', '/notice'],
                    ['ফোটো গ্যালারী', '/photo-gallery'],
                ],
                'footer_menu_1' => [
                    ['প্রতিষ্ঠানের ইতিহাস', '/demo/about'],
                    ['যোগাযোগ', '/contact'],
                    ['ট্রামস অ্যান্ড কন্ডিশন', '/contact'],
                    ['প্রাইভেসি অ্যান্ড পলিসি', '/contact'],
                ],
                'footer_menu_2' => [
                    ['পরীক্ষার ফলাফল', '/results/public'],
                    ['নোটিশ', '/notice'],
                    ['ফটো গ্যালারী', '/photo-gallery'],
                    ['ভিডিও গ্যালারী', '/video-gallery'],
                ],
                'official' => [
                    ['এডুকেশন ফলাফল', 'http://www.educationboardresults.gov.bd/'],
                    ['বেনবেইজ', 'http://www.banbeis.gov.bd/'],
                ],
            ];
            foreach ($boxGroups as $group => $links) {
                $position = 0;
                foreach ($links as [$title, $url]) {
                    Theme4Link::create([
                        'group' => $group,
                        'title' => $title,
                        'url' => $url,
                        'position' => $position++,
                        'is_active' => true,
                    ]);
                }
            }
        }

        if (! Theme4Slider::query()->exists()) {
            $position = 0;
            foreach ($demo['sliders'] as $slide) {
                Theme4Slider::create([
                    'title' => $slide['caption'] ?? '',
                    'image' => $slide['image'],
                    'position' => $position++,
                    'is_active' => true,
                ]);
            }
        }

        if (! Theme4Message::query()->exists()) {
            $position = 0;
            foreach ($demo['messages'] as $message) {
                Theme4Message::create([
                    'title' => $message['heading'],
                    'name' => $message['name'] ?? '',
                    'designation' => $message['role'] ?? '',
                    'image' => $message['photo'] ?? null,
                    'body' => $message['excerpt'] ?? '',
                    'url' => $message['url'] ?? '#',
                    'position' => $position++,
                    'show_on_home' => true,
                    'is_active' => true,
                ]);
            }
        }

        if (! Theme4Photo::query()->exists()) {
            $position = 0;
            foreach ($demo['photos'] as $photo) {
                Theme4Photo::create([
                    'title' => $photo['title'],
                    'image' => $photo['image'],
                    'position' => $position++,
                    'is_active' => true,
                ]);
            }
        }

        if (! Theme4Video::query()->exists()) {
            $position = 0;
            foreach ($demo['videos'] as $video) {
                $id = null;
                if (preg_match('~/embed/([A-Za-z0-9_-]{11})~', $video['embed'] ?? '', $match)) {
                    $id = $match[1];
                }
                Theme4Video::create([
                    'title' => $video['title'],
                    'url' => $id ? 'https://www.youtube.com/watch?v='.$id : ($video['embed'] ?? ''),
                    'position' => $position++,
                    'is_active' => true,
                ]);
            }
        }
    }
}
