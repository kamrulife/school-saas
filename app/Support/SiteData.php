<?php

namespace App\Support;

use App\Models\Theme2Link;
use App\Models\Theme2Menu;
use App\Models\Theme2Message;
use App\Models\Theme2Photo;
use App\Models\Theme2Slider;
use App\Models\Theme2Video;
use App\Models\Theme4Link;
use App\Models\Theme4Menu;
use App\Models\Theme4Message;
use App\Models\Theme4Photo;
use App\Models\Theme4Slider;
use App\Models\Theme4Video;
use App\Models\WebLink;
use App\Models\WebMenu;
use App\Services\SiteSettings;
use App\Services\WebsiteSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

/** Data shared by every public website page (menu, links, settings). Cached per request. */
class SiteData
{
    public const DEFAULT_ANTHEM = 'https://upload.wikimedia.org/wikipedia/commons/transcoded/b/bc/Amar_Sonar_Bangla_-_official_vocal_music_of_the_National_anthem_of_Bangladesh.ogg/Amar_Sonar_Bangla_-_official_vocal_music_of_the_National_anthem_of_Bangladesh.ogg.mp3';

    private ?Collection $menu = null;

    private ?Collection $links = null;

    public function __construct(public readonly WebsiteSettings $web, public readonly SiteSettings $site) {}

    /** Top-level menu items with their (active) children and grandchildren. */
    public function menu(): Collection
    {
        return $this->menu ??= WebMenu::with(['children' => fn ($q) => $q->where('is_active', true), 'children.children' => fn ($q) => $q->where('is_active', true)])
            ->whereNull('parent_id')->where('is_active', true)->orderBy('position')->orderBy('id')->get();
    }

    public function links(string $group): Collection
    {
        $this->links ??= WebLink::where('is_active', true)->orderBy('position')->orderBy('id')->get()->groupBy('group');

        return $this->links->get($group, collect());
    }

    /** Links of a group as plain arrays for the Vue pages. */
    public function linkItems(string $group): array
    {
        return $this->links($group)->map(fn (WebLink $l) => [
            'title' => $l->title,
            'url' => self::href($l->url),
            'image' => WebUploads::url($l->image),
        ])->values()->all();
    }

    /** Props every website page receives (header, menus, footer). */
    public function payload(): array
    {
        $values = $this->web->values();
        $values['web_anthem_audio'] = $values['web_anthem_audio'] ?: self::DEFAULT_ANTHEM;

        $raw = (string) $this->site->get('frontend_theme');
        $theme = in_array($raw, ['1', '2', '3', '4'], true) ? $raw : '1';
        if ($theme === '3') {
            $values = $this->applyTheme3($values);
        }
        $t2 = fn (string $key, string $default = '') => ($value = $this->site->get($key)) === null || $value === '' ? $default : (string) $value;
        $t4 = fn (string $key, string $default = '') => ($value = $this->site->get($key)) === null || $value === '' ? $default : (string) $value;
        $demo = Theme2Demo::all();
        $demo4 = Theme4Demo::all();

        $name = $this->web->schoolName();
        if ($theme === '3' && filled($this->site->get('t3_name'))) {
            $name = (string) $this->site->get('t3_name');
        } elseif ($theme === '4' && filled($this->site->get('t4_name'))) {
            $name = (string) $this->site->get('t4_name');
        } elseif ($theme === '4') {
            $name = $demo4['name'];
        }

        return [
            'name' => $name,
            'design' => $theme,
            'previewing' => $this->previewingTheme(),
            't2' => [
                'name' => $t2('t2_name', $demo['name']),
                'address' => $t2('t2_address', $demo['address']),
                'map' => $this->mapEmbed($t2('t2_map', ''), trim($t2('t2_name', $demo['name']).' '.$t2('t2_address', $demo['address']))),
                'phone' => $t2('t2_phone', $demo['phone']),
                'email' => $t2('t2_email', $demo['email']),
                'tagline' => $t2('t2_tagline', 'শিক্ষা, শৃঙ্খলা ও আলোকিত ভবিষ্যৎ'),
                'hero_title' => $t2('t2_hero_title'),
                'hero_text' => $t2('t2_hero_text', 'নোটিশ, ফলাফল, ভর্তি ও শিক্ষকদের তথ্য একসাথে।'),
                'primary' => $t2('t2_primary', '#3a6351'),
                'accent' => $t2('t2_accent', '#e48257'),
                'logo' => WebUploads::url($this->site->get('t2_logo') ?: null),
                'banner' => WebUploads::url($this->site->get('t2_banner') ?: null),
                'hotline' => WebUploads::url($this->site->get('t2_hotline') ?: null) ?: '/site/theme2/hotline1.jpg',
                'hotline_title' => $t2('t2_hotline_title', 'জরুরি হটলাইন'),
                'anthem_label' => $t2('t2_anthem_label', 'জাতীয় সংগীত'),
                'anthem' => WebUploads::url($this->site->get('t2_anthem') ?: null) ?: '/site/theme2/bd_national_anthem.mp3',
                'footer_note' => $t2('t2_footer_note', $demo['footer']['note']),
                'footer_name' => $t2('t2_footer_name', $demo['footer']['name']),
                'footer_address' => $t2('t2_footer_address', $demo['footer']['address']),
                'footer_phone' => $t2('t2_footer_phone', $demo['footer']['phone']),
                'footer_label' => $t2('t2_footer_label', $demo['footer']['label']),
                'footer_url' => $t2('t2_footer_url', $demo['footer']['url']),
                'show_slider' => $t2('t2_show_slider', '1') === '1',
                'show_events' => $t2('t2_show_events', '1') === '1',
                'show_teachers' => $t2('t2_show_teachers', '1') === '1',
                'show_messages' => $t2('t2_show_messages', '1') === '1',
            ],
            't4' => [
                'name' => $t4('t4_name', $demo4['name']),
                'address' => $t4('t4_address', $demo4['address']),
                'phone' => $t4('t4_phone', $demo4['phone']),
                'email' => $t4('t4_email', $demo4['email']),
                'eiin' => $t4('t4_eiin', (string) ($values['web_eiin'] ?? '') ?: ($demo4['eiin'] ?? '')),
                'college_code' => $t4('t4_college_code', (string) ($values['web_college_code'] ?? '') ?: ($demo4['college_code'] ?? '')),
                'primary' => $t4('t4_primary', $demo4['primary']),
                'accent' => $t4('t4_accent', $demo4['accent']),
                'logo' => WebUploads::url($this->site->get('t4_logo') ?: null) ?: $demo4['logo'],
                'mobile_logo' => WebUploads::url($this->site->get('t4_mobile_logo') ?: null) ?: $demo4['mobile_logo'],
                'promo' => WebUploads::url($this->site->get('t4_promo') ?: null),
                'ticker_title' => $t4('t4_ticker_title', $demo4['ticker_title']),
                'about_title' => $t4('t4_about_title', $demo4['about_title']),
                'about_body' => $t4('t4_about_body', $demo4['about_body']),
                'about_url' => SiteData::href($t4('t4_about_url', $demo4['about_url'])),
                'about_image' => WebUploads::url($this->site->get('t4_about_image') ?: null) ?: $demo4['about_image'],
                'footer_note' => $t4('t4_footer_note', $demo4['footer_note']),
                'footer_name' => $t4('t4_footer_name', $demo4['footer_name']),
                'footer_url' => $t4('t4_footer_url', $demo4['footer_url']),
                'copyright' => strtr($t4('t4_copyright', $demo4['copyright']), [
                    '{school}' => $t4('t4_name', $demo4['name']),
                    '{year}' => date('Y'),
                ]),
                'title_teachers' => $t4('t4_title_teachers', 'Our Teacher'),
                'title_videos' => $t4('t4_title_videos', 'Video Gallery'),
                'title_photos' => $t4('t4_title_photos', 'Notice'),
                'title_important' => $t4('t4_title_important', 'গুরুত্বপূর্ণ লিংক'),
                'title_official' => $t4('t4_title_official', 'অফিসিয়াল লিংক'),
                'title_notices' => $t4('t4_title_notices', 'নোটিশ বোর্ড'),
                'footer_menu1_title' => $t4('t4_footer_menu1_title', 'ফুটার মেনু'),
                'footer_menu2_title' => $t4('t4_footer_menu2_title', 'ফুটার মেনু'),
                'footer_contact_title' => $t4('t4_footer_contact_title', 'যোগাযোগের ঠিকানা'),
                'facebook_url' => $t4('t4_facebook_url', ''),
                'show_slider' => $t4('t4_show_slider', '1') === '1',
                'show_teachers' => $t4('t4_show_teachers', '1') === '1',
                'show_messages' => $t4('t4_show_messages', '1') === '1',
                'show_gallery' => $t4('t4_show_gallery', '1') === '1',
                'show_videos' => $t4('t4_show_videos', '1') === '1',
            ],
            'settings' => $values,
            'menu' => match ($theme) {
                '2' => $this->theme2Menu(),
                '4' => $this->theme4Menu(),
                default => $this->menuItems($this->menu()),
            },
            'logo' => match (true) {
                $theme === '3' && filled($this->site->get('t3_logo')) => WebUploads::url($this->site->get('t3_logo')),
                $theme === '4' => WebUploads::url($this->site->get('t4_logo') ?: null) ?: $demo4['logo'],
                default => $this->faviconUrl(),
            },
            'favicon' => $this->faviconUrl(),
            'sliders' => match ($theme) {
                '2' => $this->sliders(),
                '4' => $this->theme4Sliders(),
                default => [],
            },
            'messages' => match ($theme) {
                '2' => $this->homeMessages(),
                '4' => $this->theme4Messages(),
                default => [],
            },
            'videos' => match ($theme) {
                '2' => $this->homeVideos(),
                '4' => $this->theme4Videos(),
                default => [],
            },
            'photos' => match ($theme) {
                '2' => $this->homePhotos(),
                '4' => $this->theme4Photos(),
                default => [],
            },
            'events' => [],
            'tickers' => match ($theme) {
                '2' => $this->tickers(),
                '3' => $this->publicTickers(),
                '4' => $this->theme4Tickers(),
                default => [],
            },
            'logins' => $theme === '3' && ($values['web_show_logins'] ?? '') === '1' ? $this->linkItems('logins') : [],
            'boxes' => match ($theme) {
                '2' => $this->themeBoxes(),
                '4' => $this->theme4Boxes(),
                default => [],
            },
            'important' => match ($theme) {
                '2' => $this->importantLinks(),
                '3' => $this->linkItems('important'),
                '4' => $this->theme4LinkItems('important'),
                default => [],
            },
            'official' => $theme === '4' ? $this->theme4LinkItems('official') : [],
            'sidebar' => $theme === '4' ? $this->theme4LinkItems('sidebar') : [],
            'demo' => match ($theme) {
                '2' => Theme2Demo::all(),
                '4' => Theme4Demo::all(),
                default => null,
            },
            'footer' => [
                'menu1' => $theme === '4' ? $this->theme4LinkItems('footer_menu_1') : $this->linkItems('footer_menu_1'),
                'menu2' => $theme === '4' ? $this->theme4LinkItems('footer_menu_2') : $this->linkItems('footer_menu_2'),
                'more_links' => $this->linkItems('more_links'),
                'universities' => $this->linkItems('universities'),
                'social' => $this->linkItems('social'),
            ],
            'tel' => $this->telHref(match (true) {
                $theme === '3' && filled($this->site->get('t3_phone')) => (string) $this->site->get('t3_phone'),
                $theme === '4' => $t4('t4_phone', $demo4['phone']),
                default => null,
            }),
            'whatsapp' => preg_replace('/\D/', '', $this->web->get('web_whatsapp')),
            'copyright' => $theme === '4'
                ? strtr($t4('t4_copyright', $demo4['copyright']), ['{school}' => $name, '{year}' => date('Y')])
                : $this->copyright(),
            'developer' => [
                'text' => $this->site->footerCredit(),
                'icon' => $this->site->footerIconUrl(),
                'url' => $this->web->get('web_support_url') ?: 'https://surokkhait.com/',
            ],
            'spa' => self::spaSegments(),
            // Path tenancy base, e.g. "/s/school1" — empty on subdomain/custom domain.
            'base' => self::pathBase(),
        ];
    }

    /** @return string Prefix for school public URLs when using /s/{slug} tenancy */
    public static function pathBase(): string
    {
        if (! config('saas.path_tenancy', true)) {
            return '';
        }

        $slug = app(\App\Services\SchoolContext::class)->school()?->slug;
        if (! $slug) {
            return '';
        }

        return '/s/'.$slug;
    }

    private function menuItems(Collection $items): array
    {
        return $items->map(fn (WebMenu $m) => [
            'title' => $m->title,
            'url' => self::href($m->url),
            'new_tab' => (bool) $m->new_tab,
            'hide_on_top' => (bool) $m->hide_on_top,
            'children' => $this->menuItems($m->children),
        ])->values()->all();
    }

    /** First path segments of the website routes; links to them are opened without a page reload. */
    public static function spaSegments(): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => str_starts_with((string) $r->getName(), 'site.') && in_array('GET', $r->methods(), true))
            ->map(fn ($r) => explode('/', trim($r->uri(), '/'))[0])
            ->push('apply')
            ->unique()->values()->all();
    }

    public static function href(?string $url): string
    {
        $url = trim((string) $url);

        if ($url === '' || $url === '#') {
            return '#';
        }

        if (preg_match('~^([a-z][a-z0-9+.-]*:|//|#)~i', $url)) {
            return $url;
        }

        $path = '/'.ltrim($url, '/');
        $base = self::pathBase();
        if ($base === '') {
            return $path;
        }

        if ($path === '/') {
            return $base;
        }

        if ($path === $base || str_starts_with($path, $base.'/')) {
            return $path;
        }

        return $base.$path;
    }

    public function copyright(): string
    {
        return strtr($this->web->get('web_copyright'), ['{school}' => $this->web->schoolName(), '{year}' => date('Y')]);
    }

    public function telHref(?string $phone = null): string
    {
        return 'tel:'.preg_replace('/[^0-9+]/', '', $phone ?? $this->web->get('web_phone'));
    }

    /** Theme 3 keeps its own header values. Empty keys keep the school website value. */
    private function applyTheme3(array $values): array
    {
        $map = [
            't3_name' => 'web_school_name',
            't3_eiin' => 'web_eiin',
            't3_college_code' => 'web_college_code',
            't3_address' => 'web_address',
            't3_phone' => 'web_phone',
            't3_email' => 'web_email',
            't3_show_ticker' => 'web_show_ticker',
            't3_show_slider' => 'web_show_slider',
            't3_show_messages' => 'web_show_messages',
            't3_show_events' => 'web_show_events',
            't3_show_youtube' => 'web_show_youtube',
            't3_show_logins' => 'web_show_logins',
            't3_title_events' => 'web_title_events',
            't3_title_important_links' => 'web_title_important_links',
            't3_youtube_title' => 'web_youtube_title',
            't3_youtube_url' => 'web_youtube_url',
            't3_youtube_video' => 'web_youtube_video',
            't3_youtube_button' => 'web_youtube_button',
            't3_youtube_visit' => 'web_youtube_visit',
            't3_footer_menu1_title' => 'web_footer_menu1_title',
            't3_footer_menu2_title' => 'web_footer_menu2_title',
            't3_footer_contact_title' => 'web_footer_contact_title',
        ];
        foreach ($map as $from => $to) {
            $stored = $this->site->get($from);
            if ($stored !== null && $stored !== '') {
                $values[$to] = (string) $stored;
            }
        }

        return $values;
    }

    public function faviconUrl(): ?string
    {
        return $this->site->url($this->site->get('favicon'));
    }

    private function theme2Menu(): array
    {
        $items = Theme2Menu::with(['children' => fn ($query) => $query->where('is_active', true)])
            ->whereNull('parent_id')->where('is_active', true)->orderBy('position')->orderBy('id')->get();

        return $items->map(fn (Theme2Menu $item) => [
            'title' => $item->title,
            'url' => self::href($item->url),
            'new_tab' => (bool) $item->new_tab,
            'hide_on_top' => false,
            'children' => $item->children->map(fn (Theme2Menu $child) => [
                'title' => $child->title,
                'url' => self::href($child->url),
                'new_tab' => (bool) $child->new_tab,
                'children' => [],
            ])->values()->all(),
        ])->values()->all();
    }

    private function sliders(): array
    {
        return Theme2Slider::where('is_active', true)->orderBy('position')->orderBy('id')->get()
            ->map(fn ($slide) => ['image' => WebUploads::url($slide->image), 'caption' => $slide->title])
            ->filter(fn ($slide) => $slide['image'])->values()->all();
    }

    private function homeMessages(): array
    {
        return Theme2Message::where('show_on_home', true)->orderBy('position')->orderBy('id')->limit(8)->get()
            ->map(fn (Theme2Message $message) => [
                'heading' => $message->title,
                'name' => $message->name,
                'role' => $message->designation,
                'photo' => WebUploads::url($message->image),
                'url' => $message->url ? self::href($message->url) : '/t2-message/'.$message->id,
            ])->values()->all();
    }

    private function homeVideos(): array
    {
        return Theme2Video::where('is_active', true)->orderBy('position')->orderBy('id')->limit(3)->get()
            ->map(function (Theme2Video $video) {
                $id = $video->youtubeId();

                return $id ? ['title' => $video->title, 'embed' => 'https://www.youtube.com/embed/'.$id] : null;
            })->filter()->values()->all();
    }

    private function homePhotos(): array
    {
        return Theme2Photo::where('is_active', true)->orderBy('position')->orderBy('id')->limit(12)->get()
            ->map(fn (Theme2Photo $photo) => [
                'image' => WebUploads::url($photo->image),
                'title' => $photo->title,
            ])->filter(fn ($photo) => $photo['image'])->values()->all();
    }

    private function tickers(): array
    {
        return $this->theme2LinkItems('ticker');
    }

    /** Theme 3 scrolling bar: Links & tickers → Scrolling news (marquee). */
    private function publicTickers(): array
    {
        return collect($this->linkItems('ticker'))
            ->map(fn ($link) => [
                'title' => $link['title'],
                'url' => filled($link['url'] ?? null) && $link['url'] !== '#' ? $link['url'] : '/notice',
            ])
            ->filter(fn ($item) => filled($item['title'] ?? null))
            ->values()
            ->all();
    }

    public function importantLinks(): array
    {
        return $this->theme2LinkItems('important');
    }

    private function themeBoxes(): array
    {
        $icon = fn (string $file) => '/site/theme2/assets/images/icon/'.$file;
        $defs = [
            ['শিক্ষার্থী ও অভিভাবকদের কর্ণার', 'Examination_ex.png', 'students_corner', [
                ['title' => 'শিক্ষার্থী লগইন', 'url' => '/student-login'],
                ['title' => 'অভিভাবক লগইন', 'url' => '/student-login'],
                ['title' => 'অনলাইন রেজাল্ট', 'url' => '/results/public'],
                ['title' => 'অনলাইন এডমিশন', 'url' => '/apply'],
                ['title' => 'এডমিট কার্ড', 'url' => '/admit-card'],
            ]],
            ['শিক্ষক ও স্টাফদের কর্ণার', 'course-list.png', 'logins', [
                ['title' => 'শিক্ষক লগইন', 'url' => '/login'],
                ['title' => 'স্টাফ লগইন', 'url' => '/login'],
                ['title' => 'শিক্ষক মণ্ডলীদের তালিকা', 'url' => '/teachers'],
                ['title' => 'স্টাফদের তালিকা', 'url' => '/office-staff'],
                ['title' => 'লাইব্রেরিয়ান লগইন', 'url' => '/login'],
            ]],
            ['সকল ডাউনলোড', 'download.png', 'services', [
                ['title' => 'এডমিট কার্ড ডাউনলোড', 'url' => '/admit-card'],
                ['title' => 'মার্কশিট ডাউনলোড', 'url' => '/results/public'],
                ['title' => 'সার্টিফিকেট ডাউনলোড', 'url' => '/certificate'],
                ['title' => 'পরীক্ষার রুটিন', 'url' => '/routine'],
                ['title' => 'ভর্তি ফরম ডাউনলোড', 'url' => '/apply'],
            ]],
            ['একাডেমিক তথ্য', 'scholarship.png', 'corner1', [
                ['title' => 'প্রতিষ্ঠানের ইতিহাস', 'url' => '/demo/about'],
                ['title' => 'পরীক্ষার ফলাফল', 'url' => '/results/public'],
                ['title' => 'নোটিশ', 'url' => '/notice'],
                ['title' => 'ফোটো গ্যালারী', 'url' => '/demo/gallery'],
                ['title' => 'ভিডিও গ্যালারী', 'url' => '/video-gallery'],
            ]],
            ['আইন ও বিধি', 'ain.png', 't2_laws', [
                ['title' => 'বিভাগীয় আইন', 'url' => 'http://bdlaws.minlaw.gov.bd/'],
                ['title' => 'বিধিমালা', 'url' => 'http://bangladesh.gov.bd/site/view/polic'],
                ['title' => 'নীতিমালা', 'url' => 'https://bangladesh.gov.bd/site/view/policy'],
                ['title' => 'প্রজ্ঞাপন ও পরিপত্র', 'url' => 'https://bangladesh.gov.bd/site/view/policy'],
            ]],
            ['কর্মসম্পাদন ব্যবস্থাপনা', 'kormo.png', 't2_performance', [
                ['title' => 'প্রজ্ঞাপন/পরিপত্র/নীতিমালা', 'url' => 'https://bangladesh.gov.bd/site/view/policy'],
                ['title' => 'চুক্তিসমূহ', 'url' => 'https://bangladesh.gov.bd/site/view/policy'],
                ['title' => 'চুক্তির কাঠামো', 'url' => 'https://bangladesh.gov.bd/site/view/policy'],
                ['title' => 'এপিএমএস', 'url' => 'http://gpmsnew.bcc.gov.bd/'],
            ]],
            ['বিভিন্ন বাতায়ন', 'bataon.png', 't2_portals', [
                ['title' => 'মন্ত্রণালয়ের বাতায়ন', 'url' => 'https://bangladesh.gov.bd/'],
                ['title' => 'অধিদপ্তরের বাতায়ন', 'url' => 'https://www.bangladesh.gov.bd/'],
                ['title' => 'বিভাগীয় বাতায়ন', 'url' => 'https://bangladesh.gov.bd/'],
                ['title' => 'জেলা বাতায়ন', 'url' => 'https://www.bangladesh.gov.bd/'],
            ]],
            ['জরূরি কল', '99.png', 't2_emergency', [
                ['title' => '৩৩৩ থেকে তথ্য-সেবা', 'url' => 'https://bangladesh.gov.bd/'],
                ['title' => 'কল সেন্টারসমূহ', 'url' => 'https://www.bangladesh.gov.bd/'],
                ['title' => 'হেল্পডেস্ক', 'url' => 'https://www.bangladesh.gov.bd/'],
                ['title' => 'ডাক্তারের সাথে যোগাযোগ', 'url' => 'https://www.bangladesh.gov.bd/'],
            ]],
        ];

        return array_map(function (array $def, int $index) use ($icon) {
            [$title, $file, $group, $fallback] = $def;
            $items = $this->theme2LinkItems($group);

            return [
                'title' => $this->boxTitle($index + 1, $title),
                'icon' => $icon($file),
                'items' => $items ?: $fallback,
            ];
        }, $defs, array_keys($defs));
    }

    private function theme2LinkItems(string $group): array
    {
        return Theme2Link::where('is_active', true)->where('group', $group)->orderBy('position')->orderBy('id')->get()
            ->map(fn (Theme2Link $link) => [
                'title' => $link->title,
                'url' => self::href($link->url),
                'image' => WebUploads::url($link->image),
            ])->values()->all();
    }

    private function mapEmbed(string $value, string $fallback): string
    {
        $value = trim($value) !== '' ? trim($value) : $fallback;
        if (preg_match('/src=["\']([^"\']+)["\']/', $value, $match)) {
            return $match[1];
        }
        if (preg_match('~^https?://~i', $value) && (str_contains($value, 'output=embed') || str_contains($value, '/maps/embed'))) {
            return $value;
        }
        if (preg_match('~[?&]q=([^&]+)~', $value, $match)) {
            return 'https://maps.google.com/maps?q='.$match[1].'&z=16&output=embed';
        }

        return 'https://maps.google.com/maps?q='.rawurlencode($value).'&z=16&output=embed';
    }

    private function boxTitle(int $number, string $default): string
    {
        $value = $this->site->get('t2_box_'.$number.'_title');

        return $value === null || $value === '' ? $default : (string) $value;
    }

    private function theme4Menu(): array
    {
        $items = Theme4Menu::with(['children' => fn ($query) => $query->where('is_active', true)])
            ->whereNull('parent_id')->where('is_active', true)->orderBy('position')->orderBy('id')->get();

        return $items->map(fn (Theme4Menu $item) => [
            'title' => $item->title,
            'url' => self::href($item->url),
            'new_tab' => (bool) $item->new_tab,
            'hide_on_top' => false,
            'children' => $item->children->map(fn (Theme4Menu $child) => [
                'title' => $child->title,
                'url' => self::href($child->url),
                'new_tab' => (bool) $child->new_tab,
                'children' => [],
            ])->values()->all(),
        ])->values()->all();
    }

    private function theme4Sliders(): array
    {
        $slides = Theme4Slider::where('is_active', true)->orderBy('position')->orderBy('id')->get()
            ->map(fn ($slide) => ['image' => WebUploads::url($slide->image), 'caption' => $slide->title])
            ->filter(fn ($slide) => $slide['image'])->values()->all();

        return $slides;
    }

    private function theme4Messages(): array
    {
        return Theme4Message::where('show_on_home', true)->orderBy('position')->orderBy('id')->limit(8)->get()
            ->map(fn (Theme4Message $message) => [
                'heading' => $message->title,
                'name' => $message->name,
                'role' => $message->designation,
                'photo' => WebUploads::url($message->image),
                'excerpt' => \Illuminate\Support\Str::limit(strip_tags((string) $message->body), 180),
                'url' => $message->url ? self::href($message->url) : '#',
            ])->values()->all();
    }

    private function theme4Videos(): array
    {
        return Theme4Video::where('is_active', true)->orderBy('position')->orderBy('id')->limit(6)->get()
            ->map(function (Theme4Video $video) {
                $id = $video->youtubeId();

                return $id ? [
                    'title' => $video->title,
                    'embed' => 'https://www.youtube.com/embed/'.$id,
                    'url' => 'https://www.youtube.com/watch?v='.$id,
                    'thumb' => 'https://i.ytimg.com/vi/'.$id.'/mqdefault.jpg',
                ] : null;
            })->filter()->values()->all();
    }

    private function theme4Photos(): array
    {
        return Theme4Photo::where('is_active', true)->orderBy('position')->orderBy('id')->limit(12)->get()
            ->map(fn (Theme4Photo $photo) => [
                'image' => WebUploads::url($photo->image),
                'title' => $photo->title,
                'url' => '/photo-gallery',
            ])->filter(fn ($photo) => $photo['image'])->values()->all();
    }

    private function theme4Tickers(): array
    {
        return $this->theme4LinkItems('ticker');
    }

    private function theme4Boxes(): array
    {
        $icon = fn (string $file) => '/site/theme4/assets/images/'.$file;
        $defs = [
            ['শিক্ষার্থী ও অভিভাবকদের কর্ণার', 'menu01.png', 'students_corner', 'information-title1'],
            ['শিক্ষক ও স্টাফদের কর্ণার', 'menu02.png', 'logins', 'information-title2'],
            ['সকল ডাউনলোড', 'menu03.png', 'services', 'information-title3'],
            ['একাডেমিক তথ্য', 'menu04.png', 'corner1', 'information-title4'],
        ];

        return array_map(function (array $def, int $index) use ($icon) {
            [$title, $file, $group, $titleClass] = $def;
            $items = $this->theme4LinkItems($group);
            $stored = $this->site->get('t4_box_'.($index + 1).'_title');

            return [
                'title' => ($stored === null || $stored === '') ? $title : (string) $stored,
                'icon' => $icon($file),
                'title_class' => $titleClass,
                'items' => $items,
            ];
        }, $defs, array_keys($defs));
    }

    private function previewingTheme(): ?string
    {
        return ThemePreview::active();
    }

    private function theme4LinkItems(string $group): array
    {
        return Theme4Link::where('is_active', true)->where('group', $group)->orderBy('position')->orderBy('id')->get()
            ->map(fn (Theme4Link $link) => [
                'title' => $link->title,
                'url' => self::href($link->url),
                'image' => WebUploads::url($link->image),
            ])->values()->all();
    }
}
