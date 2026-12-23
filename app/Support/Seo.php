<?php

namespace App\Support;

use App\Models\Employee;
use App\Models\Notice;
use App\Models\SeoPage;
use App\Models\Setting;
use App\Models\Student;
use App\Models\WebAlbum;
use App\Models\WebEvent;
use App\Models\WebMessage;
use App\Models\WebPage;
use App\Models\WebPerson;
use App\Models\Theme2Message;
use App\Models\WebSlider;
use App\Models\WebVideo;
use App\Services\SiteSettings;
use App\Services\WebsiteSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/** Per-page search and share tags for the public website. */
class Seo
{
    public function __construct(private readonly WebsiteSettings $web, private readonly SiteSettings $site) {}

    /** @return list<array{path: string, label: string}> */
    public function catalog(): array
    {
        $pages = [
            ['path' => '/', 'label' => 'Home', 'title' => ''],
            ['path' => '/notice', 'label' => 'Notices', 'title' => 'বিজ্ঞপ্তি'],
            ['path' => '/notice/*', 'label' => 'Notice detail', 'title' => ''],
            ['path' => '/event', 'label' => 'Events', 'title' => 'ইভেন্ট'],
            ['path' => '/event/*', 'label' => 'Event detail', 'title' => ''],
            ['path' => '/teachers', 'label' => 'Teachers', 'title' => 'শিক্ষক মণ্ডলী'],
            ['path' => '/teachers/*', 'label' => 'Teacher profile', 'title' => ''],
            ['path' => '/office-staff', 'label' => 'Office staff', 'title' => 'কর্মকর্তা কর্মচারী বৃন্দ'],
            ['path' => '/office-staff/*', 'label' => 'Staff profile', 'title' => ''],
            ['path' => '/courses', 'label' => 'Courses', 'title' => 'কোর্স'],
            ['path' => '/page/*', 'label' => 'Page detail', 'title' => ''],
            ['path' => '/photo-gallery', 'label' => 'Photo gallery', 'title' => 'ফটো গ্যালারী'],
            ['path' => '/photo-gallery/*', 'label' => 'Photo album', 'title' => ''],
            ['path' => '/video-gallery', 'label' => 'Video gallery', 'title' => 'ভিডিও গ্যালারী'],
            ['path' => '/video-gallery/*', 'label' => 'Video album', 'title' => ''],
            ['path' => '/downloads', 'label' => 'Downloads', 'title' => 'ডাউনলোড'],
            ['path' => '/routine', 'label' => 'Class routine', 'title' => 'রুটিন'],
            ['path' => '/vacation', 'label' => 'Holidays', 'title' => 'ছুটির তালিকা'],
            ['path' => '/transport', 'label' => 'Transport', 'title' => 'পরিবহন'],
            ['path' => '/result', 'label' => 'Result', 'title' => 'ফলাফল'],
            ['path' => '/admit-card', 'label' => 'Admit card', 'title' => 'এডমিট কার্ড'],
            ['path' => '/certificate', 'label' => 'Certificate', 'title' => 'সার্টিফিকেট'],
            ['path' => '/exam-results', 'label' => 'Board results', 'title' => 'বোর্ড ফলাফল'],
            ['path' => '/important-links', 'label' => 'Important links', 'title' => 'গুরুত্বপূর্ণ লিঙ্ক'],
            ['path' => '/student', 'label' => 'Students', 'title' => 'ছাত্রছাত্রীবৃন্দ'],
            ['path' => '/student/*', 'label' => 'Student profile', 'title' => ''],
            ['path' => '/student-attendance', 'label' => 'Attendance', 'title' => 'উপস্থিতি'],
            ['path' => '/contact', 'label' => 'Contact', 'title' => 'যোগাযোগ'],
            ['path' => '/apply', 'label' => 'Admission', 'title' => 'ভর্তি আবেদন'],
            ['path' => '/apply/status/*', 'label' => 'Admission status', 'title' => 'ভর্তি আবেদন'],
            ['path' => '/results/public', 'label' => 'Public result', 'title' => 'পাবলিক ফলাফল'],
            ['path' => '/bani/*', 'label' => 'Message detail', 'title' => ''],
        ];

        if ($this->theme() === '2') {
            $pages[] = ['path' => '/demo/about', 'label' => 'প্রতিষ্ঠানের ইতিহাস', 'title' => 'প্রতিষ্ঠানের ইতিহাস'];
            $pages[] = ['path' => '/demo/gallery', 'label' => 'ফটো গ্যালারী', 'title' => 'ফটো গ্যালারী'];
            $pages[] = ['path' => '/demo/president', 'label' => 'সভাপতির বাণী', 'title' => 'সভাপতির বাণী'];
            $pages[] = ['path' => '/demo/principal', 'label' => 'প্রিন্সিপালের বাণী', 'title' => 'প্রিন্সিপালের বাণী'];
            $pages[] = ['path' => '/t2-message/*', 'label' => 'থিম ২ বাণী', 'title' => 'বাণী'];
        }

        foreach (WebPerson::GROUPS as [$label, $slug]) {
            $pages[] = ['path' => '/'.$slug, 'label' => $label, 'title' => $label];
        }

        return $pages;
    }

    public function allowedPath(string $path): bool
    {
        return collect($this->catalog())->contains(fn ($page) => $page['path'] === $path);
    }

    /** @return list<array<string, mixed>> */
    public function adminRows(): array
    {
        $saved = SeoPage::query()->where('theme', $this->theme())->get()->keyBy('path');

        return collect($this->catalog())->map(function (array $page) use ($saved) {
            $row = $saved->get($page['path']);

            return [
                'path' => $page['path'],
                'label' => $page['label'],
                'meta_title' => (string) ($row->meta_title ?? ''),
                'meta_description' => (string) ($row->meta_description ?? ''),
                'meta_keywords' => (string) ($row->meta_keywords ?? ''),
                'og_title' => (string) ($row->og_title ?? ''),
                'og_description' => (string) ($row->og_description ?? ''),
                'og_image_url' => WebUploads::url($row->og_image ?? null),
            ];
        })->all();
    }

    /** @return array<string, string> */
    public function forPath(string $path): array
    {
        $path = $this->normalize($path);
        $saved = $this->match($path);
        $content = $this->content($path);
        $school = $this->schoolName();
        $siteDescription = trim($this->web->get('web_meta_description'));
        $siteKeywords = trim($this->web->get('web_meta_keywords'));

        $pageTitle = $content['title'] !== '' ? $content['title'] : $this->catalogTitle($path);
        $savedTitle = trim((string) ($saved?->meta_title ?? ''));
        // A notice, teacher, or speech page keeps its own heading. A saved label is only a template when it contains {title}.
        if ($content['title'] !== '' && ! str_contains($savedTitle, '{title}')) {
            $title = $content['title'].' | '.$school;
        } else {
            $title = $this->fill($savedTitle, $pageTitle);
            if ($title === '') {
                $title = $pageTitle !== '' ? $pageTitle.' | '.$school : $school;
            }
        }

        $savedDescription = trim((string) ($saved?->meta_description ?? ''));
        if ($content['description'] !== '' && ! str_contains($savedDescription, '{title}')) {
            $description = $content['description'];
        } else {
            $description = $this->fill($savedDescription, $pageTitle);
            if ($description === '') {
                $description = $content['description'] !== '' ? $content['description'] : $siteDescription;
            }
        }
        if ($description === '' && $pageTitle !== '') {
            $description = $pageTitle.'। '.$school;
        }

        $savedOg = trim((string) ($saved?->og_title ?? ''));
        if ($content['title'] !== '' && ! str_contains($savedOg, '{title}')) {
            $ogTitle = $content['title'];
        } else {
            $ogTitle = $this->fill($savedOg, $pageTitle) ?: $title;
        }
        $savedOgDescription = trim((string) ($saved?->og_description ?? ''));
        if ($content['description'] !== '' && ! str_contains($savedOgDescription, '{title}')) {
            $ogDescription = $content['description'];
        } else {
            $ogDescription = $this->fill($savedOgDescription, $pageTitle) ?: $description;
        }
        $image = WebUploads::url($saved?->og_image) ?: $content['image'] ?: $this->defaultImage();

        return [
            'title' => $title,
            'description' => $this->plain($description, 180),
            'keywords' => trim((string) ($saved?->meta_keywords ?: $siteKeywords)),
            'og_title' => $this->plain($ogTitle, 120),
            'og_description' => $this->plain($ogDescription, 200),
            'og_image' => $this->absolute($image),
            'url' => url($path === '/' ? '/' : $path),
            'site_name' => $school,
            'type' => 'website',
            'google_verification' => $this->googleVerification(),
        ];
    }

    public function googleVerification(): string
    {
        return trim((string) Setting::query()->where('key', 'seo_google_verification')->value('value'));
    }

    public function saveGoogleVerification(string $raw): string
    {
        $code = trim($raw);
        if (preg_match('/content\s*=\s*["\']([^"\']+)["\']/i', $code, $match)) {
            $code = $match[1];
        }
        $code = trim($code);
        Setting::query()->updateOrCreate(['key' => 'seo_google_verification'], ['value' => $code]);

        return $code;
    }

    /** @return list<array{loc: string, lastmod: string}> */
    public function urls(): array
    {
        return Cache::remember('seo.sitemap.'.$this->theme(), 3600, function () {
            $rows = [];
            $push = function (string $path, $updated = null) use (&$rows) {
                $path = $this->normalize($path);
                $rows[$path] = [
                    'loc' => url($path === '/' ? '/' : $path),
                    'lastmod' => optional($updated)->toDateString() ?: now()->toDateString(),
                ];
            };

            foreach ($this->catalog() as $page) {
                if (! str_contains($page['path'], '*')) {
                    $push($page['path']);
                }
            }

            Notice::query()->where('is_public', true)->orderByDesc('id')->limit(500)
                ->get(['id', 'updated_at'])->each(fn ($row) => $push('/notice/'.$row->id, $row->updated_at));

            WebEvent::query()->orderByDesc('id')->limit(300)
                ->get(['slug', 'updated_at'])->each(fn ($row) => $push('/event/'.$row->slug, $row->updated_at));

            WebPage::query()->where('is_active', true)->orderByDesc('id')->limit(300)
                ->get(['slug', 'updated_at'])->each(fn ($row) => $push('/page/'.$row->slug, $row->updated_at));

            WebAlbum::query()->orderByDesc('id')->limit(200)
                ->get(['slug', 'updated_at'])->each(fn ($row) => $push('/photo-gallery/'.$row->slug, $row->updated_at));

            WebMessage::query()->orderByDesc('id')->limit(100)
                ->get(['slug', 'updated_at'])->each(fn ($row) => $push('/bani/'.$row->slug, $row->updated_at));

            if ($this->theme() === '2') {
                Theme2Message::query()->orderBy('position')->orderBy('id')->limit(50)
                    ->get(['id', 'updated_at'])->each(fn ($row) => $push('/t2-message/'.$row->id, $row->updated_at));
            }

            Employee::query()->where('status', 'active')->whereIn('web_group', ['teacher', 'staff'])->orderBy('id')->limit(300)
                ->get(['id', 'web_group', 'updated_at'])->each(function ($row) use ($push) {
                    $push(($row->web_group === 'staff' ? '/office-staff/' : '/teachers/').$row->id, $row->updated_at);
                });

            WebVideo::query()->orderBy('position')->get(['album', 'updated_at'])
                ->groupBy(fn ($video) => $video->album ?: 'ভিডিও')
                ->each(function ($videos, $name) use ($push) {
                    $push('/video-gallery/'.rawurlencode((string) $name), $videos->max('updated_at'));
                });

            return array_values($rows);
        });
    }

    public function theme(): string
    {
        return $this->site->get('frontend_theme') === '2' ? '2' : '1';
    }

    public function schoolName(): string
    {
        if ($this->theme() === '2') {
            $name = trim((string) $this->site->get('t2_name'));

            return $name !== '' ? $name : Theme2Demo::all()['name'];
        }

        return $this->web->schoolName();
    }

    public function forgetSitemap(): void
    {
        Cache::forget('seo.sitemap');
        Cache::forget('seo.sitemap.1');
        Cache::forget('seo.sitemap.2');
    }

    private function catalogTitle(string $path): string
    {
        $page = collect($this->catalog())->firstWhere('path', $path);

        return trim((string) ($page['title'] ?? ''));
    }

    private function normalize(string $path): string
    {
        $path = rawurldecode(parse_url($path, PHP_URL_PATH) ?: '/');
        $path = '/'.trim($path, '/');

        return $path === '/' ? '/' : $path;
    }

    private function match(string $path): ?SeoPage
    {
        $rows = SeoPage::query()->where('theme', $this->theme())->get();
        $exact = $rows->firstWhere('path', $path);
        if ($exact) {
            return $exact;
        }

        return $rows
            ->filter(fn (SeoPage $row) => str_ends_with($row->path, '/*') && str_starts_with($path, substr($row->path, 0, -1)))
            ->sortByDesc(fn (SeoPage $row) => strlen($row->path))
            ->first();
    }

    /** @return array{title: string, description: string, image: ?string} */
    private function content(string $path): array
    {
        $empty = ['title' => '', 'description' => '', 'image' => null];
        $parts = explode('/', trim($path, '/'));
        $head = $parts[0] ?? '';
        $rest = implode('/', array_slice($parts, 1));

        if ($path === '/') {
            return $empty;
        }

        try {
            return match ($head) {
                'notice' => $this->notice($rest) ?: $empty,
                'event' => $this->event($rest) ?: $empty,
                'teachers', 'office-staff' => $this->employee($rest) ?: $empty,
                'page' => $this->page($rest) ?: $empty,
                'photo-gallery' => $this->album($rest) ?: $empty,
                'video-gallery' => $this->videos($rest) ?: $empty,
                'bani' => $this->message($rest) ?: $empty,
                'demo' => $this->demo($rest) ?: $empty,
                't2-message' => $this->themeSpeech($rest) ?: $empty,
                'student' => $head === 'student' && $rest !== '' && $rest !== 'attendance' ? ($this->student($rest) ?: $empty) : $empty,
                default => $empty,
            };
        } catch (\Throwable) {
            return $empty;
        }
    }

    private function notice(string $id): ?array
    {
        if ($id === '' || ! ctype_digit($id)) {
            return null;
        }
        $notice = Notice::query()->where('is_public', true)->find($id);

        return $notice ? [
            'title' => (string) $notice->title,
            'description' => (string) $notice->body,
            'image' => null,
        ] : null;
    }

    private function event(string $slug): ?array
    {
        if ($slug === '') {
            return null;
        }
        $event = WebEvent::query()->where('slug', $slug)->first();

        return $event ? [
            'title' => (string) $event->title,
            'description' => (string) $event->body,
            'image' => WebUploads::url($event->image),
        ] : null;
    }

    private function employee(string $id): ?array
    {
        if ($id === '' || ! ctype_digit($id)) {
            return null;
        }
        $employee = Employee::query()->where('status', 'active')->where('web_group', '!=', 'hidden')->find($id);

        return $employee ? [
            'title' => (string) $employee->name,
            'description' => trim($employee->designation.' '.$employee->bio),
            'image' => WebUploads::url($employee->photo),
        ] : null;
    }

    private function page(string $slug): ?array
    {
        if ($slug === '') {
            return null;
        }
        $page = WebPage::query()->where('is_active', true)->where('slug', $slug)->first();

        return $page ? [
            'title' => (string) $page->title,
            'description' => (string) $page->body,
            'image' => WebUploads::url($page->image),
        ] : null;
    }

    private function album(string $slug): ?array
    {
        if ($slug === '') {
            return null;
        }
        $album = WebAlbum::query()->with(['photos' => fn ($q) => $q->orderBy('position')->orderBy('id')])->where('slug', $slug)->first();

        return $album ? [
            'title' => (string) $album->title,
            'description' => '',
            'image' => WebUploads::url($album->cover ?: $album->photos->first()?->image),
        ] : null;
    }

    private function videos(string $name): ?array
    {
        if ($name === '') {
            return null;
        }
        $name = rawurldecode($name);
        $video = WebVideo::query()->get()->first(fn (WebVideo $row) => ($row->album ?: 'ভিডিও') === $name);
        $id = $video?->youtubeId();

        return [
            'title' => $name,
            'description' => (string) ($video->title ?? ''),
            'image' => $id ? 'https://img.youtube.com/vi/'.$id.'/hqdefault.jpg' : null,
        ];
    }

    private function demo(string $page): ?array
    {
        $demo = Theme2Demo::page($page);
        if (! $demo) {
            return null;
        }
        if ($page === 'about') {
            $title = trim((string) $this->site->get('t2_about_title'));
            $body = (string) $this->site->get('t2_about_body');
            if ($title !== '') {
                $demo['title'] = $title;
            }
            if (trim(strip_tags($body)) !== '') {
                $demo['body'] = $body;
            }
            if ($photo = WebUploads::url($this->site->get('t2_about_image'))) {
                $demo['image'] = $photo;
            }
        }
        $message = Theme2Message::forDemoPage($page);
        if ($message) {
            $demo['title'] = $message->title;
            if (trim(strip_tags((string) $message->body)) !== '') {
                $demo['body'] = (string) $message->body;
            }
            if ($photo = WebUploads::url($message->image)) {
                $demo['image'] = $photo;
            }
        }
        $image = $demo['image'] ?? null;
        if (! $image && ! empty($demo['photos'][0]['image'])) {
            $image = $demo['photos'][0]['image'];
        }

        return [
            'title' => trim((string) ($demo['title'] ?? ''), " \t\n\r\0\x0B:："),
            'description' => (string) ($demo['body'] ?? ''),
            'image' => $image,
        ];
    }

    private function themeSpeech(string $id): ?array
    {
        if ($id === '' || ! ctype_digit($id)) {
            return null;
        }
        $message = Theme2Message::query()->find($id);
        if (! $message) {
            return null;
        }

        return [
            'title' => (string) $message->title,
            'description' => (string) $message->body,
            'image' => WebUploads::url($message->image),
        ];
    }

    private function message(string $slug): ?array
    {
        if ($slug === '') {
            return null;
        }
        $message = WebMessage::query()->where('slug', $slug)->first();

        return $message ? [
            'title' => (string) $message->heading,
            'description' => (string) $message->body,
            'image' => WebUploads::url($message->photo),
        ] : null;
    }

    private function student(string $id): ?array
    {
        if (! $this->web->on('web_show_students') || ! ctype_digit($id)) {
            return null;
        }
        $student = Student::query()->with('schoolClass:id,name')->where('status', 'active')->find($id);
        if (! $student) {
            return null;
        }

        return [
            'title' => (string) ($student->name_bn ?: $student->name),
            'description' => trim((string) $student->schoolClass?->name),
            'image' => $student->photoUrl(),
        ];
    }

    private function fill(?string $template, string $title): string
    {
        $template = trim((string) $template);
        if ($template === '') {
            return '';
        }

        return trim(str_replace('{title}', $title, $template));
    }

    private function plain(string $value, int $limit): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($value))) ?? '');

        return Str::limit($text, $limit, '...');
    }

    private function defaultImage(): ?string
    {
        if ($this->theme() === '2') {
            $banner = WebUploads::url($this->site->get('t2_banner') ?: null);

            return $banner ?: '/site/theme2/demo/images/prime_minister1.png';
        }

        $banner = $this->web->url('web_banner_desktop');
        if ($banner) {
            return $banner;
        }
        $slider = WebSlider::query()->where('is_active', true)->orderBy('position')->value('image');

        return $slider ? WebUploads::url($slider) : $this->site->pwaIconUrl(512);
    }

    private function absolute(?string $url): string
    {
        if (! $url) {
            return '';
        }

        return preg_match('~^https?://~i', $url) ? $url : url($url);
    }
}
