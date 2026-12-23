<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Exam;
use App\Models\Holiday;
use App\Models\Notice;
use App\Models\Routine;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\Theme2Message;
use App\Models\Theme2Photo;
use App\Models\Theme2Video;
use App\Models\Theme4Message;
use App\Models\Theme4Photo;
use App\Models\Theme4Video;
use App\Models\TransportRoute;
use App\Models\WebAlbum;
use App\Models\WebPhoto;
use App\Models\WebBoardResult;
use App\Models\WebContactMessage;
use App\Models\WebDownload;
use App\Models\WebEvent;
use App\Models\WebMessage;
use App\Models\WebPage;
use App\Models\WebPerson;
use App\Models\WebSlider;
use App\Models\WebVideo;
use App\Services\Payments\PaymentGateways;
use App\Services\SiteSettings;
use App\Services\WebsiteSettings;
use App\Support\Bn;
use App\Support\SiteData;
use App\Support\Theme2Demo;
use App\Support\WebUploads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/** Public school website: Inertia pages rendered by the separate website Vue app (resources/js/site.js). */
class SiteController extends Controller
{
    public function __construct(private readonly SiteData $sd, private readonly WebsiteSettings $web) {}

    private function render(string $page, array $props = [], ?string $title = null): Response
    {
        return Inertia::render('Site/'.$page, $props + ['title' => $title]);
    }

    private static function text(?string $html, int $limit): string
    {
        return Str::limit(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $html)))), $limit, '...');
    }

    private static function img(?string $path): ?string
    {
        return WebUploads::url($path);
    }

    private function aboutHtml(string $body): string
    {
        $body = trim($body);
        if ($body === '' || $body !== strip_tags($body)) {
            return $body;
        }

        return implode('', array_map(
            fn (string $line) => '<div>'.e($line).'</div>',
            preg_split("/\r\n|\n|\r/", $body) ?: []
        ));
    }

    public function themeDemo(string $page): Response
    {
        $site = app(SiteSettings::class);
        $theme = (string) $site->get('frontend_theme');

        if ($theme === '4') {
            if ($page === 'gallery') {
                $photos = Theme4Photo::query()->where('is_active', true)->orderBy('position')->orderBy('id')->get()
                    ->map(fn (Theme4Photo $photo) => [
                        'image' => self::img($photo->image),
                        'title' => $photo->title,
                        'created' => optional($photo->created_at)->toDateString(),
                        'updated' => optional($photo->updated_at)->toDateString(),
                    ])->filter(fn (array $photo) => $photo['image'])->values()->all();

                return $this->render('Albums', [
                    'photos' => $photos,
                    'albums' => [],
                ], $this->pageTitle('web_page_title_albums', 'ফটো গ্যালারী'));
            }

            $title = '';
            $body = '';
            $image = null;

            if ($page === 'about') {
                $title = trim((string) $site->get('t4_about_title')) ?: 'প্রতিষ্ঠানের ইতিহাস';
                $body = $this->aboutHtml((string) $site->get('t4_about_body'));
                $image = self::img($site->get('t4_about_image')) ?: '/site/theme4/demo/home/wellcome1.jpg';
            }

            $message = Theme4Message::forDemoPage($page);
            if ($message) {
                $title = $message->title;
                if (trim(strip_tags((string) $message->body)) !== '') {
                    $body = (string) $message->body;
                }
                $image = self::img($message->image) ?: $image;
            }

            abort_unless($title !== '', 404);

            return $this->render('Page', [
                'page' => [
                    'title' => $title,
                    'image' => $image,
                    'body' => $body,
                    'date' => null,
                    'file' => null,
                ],
            ], $title);
        }

        $demo = Theme2Demo::page($page);
        abort_unless($demo, 404);

        if ($page === 'about') {
            $title = trim((string) $site->get('t2_about_title'));
            $body = $this->aboutHtml((string) $site->get('t2_about_body'));
            if ($title !== '') {
                $demo['title'] = $title;
            }
            if (trim(strip_tags($body)) !== '') {
                $demo['body'] = $body;
            }
            if ($image = self::img($site->get('t2_about_image'))) {
                $demo['image'] = $image;
            }
        }

        if ($page === 'gallery') {
            $demo['gallery'] = true;
            $demo['photos'] = Theme2Photo::query()->where('is_active', true)->orderBy('position')->orderBy('id')->get()
                ->map(fn (Theme2Photo $photo) => [
                    'image' => self::img($photo->image),
                    'title' => $photo->title,
                    'created' => optional($photo->created_at)->toDateString(),
                    'updated' => optional($photo->updated_at)->toDateString(),
                ])->filter(fn (array $photo) => $photo['image'])->values()->all();
        }

        $message = Theme2Message::forDemoPage($page);
        if ($message) {
            $demo['title'] = $message->title;
            $demo['speech'] = true;
            if (trim(strip_tags((string) $message->body)) !== '') {
                $demo['body'] = (string) $message->body;
            }
            if ($image = self::img($message->image)) {
                $demo['image'] = $image;
            }
        }

        return $this->render('Theme2Demo', $demo, $demo['title']);
    }

    public function themeMessage(Theme2Message $message): Response
    {
        return $this->render('Theme2Demo', [
            'title' => $message->title,
            'image' => self::img($message->image),
            'body' => (string) $message->body,
            'images' => [],
            'speech' => true,
        ], $message->title);
    }

    public function home(Request $request): Response
    {
        $newVisit = ! $request->session()->has('web_visited');
        $request->session()->put('web_visited', true);

        $people = WebPerson::whereIn('group', ['governing', 'harassment', 'cabinet'])->orderBy('position')->orderBy('id')->get()->groupBy('group');
        $person = fn (WebPerson $p) => $p->only(['name', 'category', 'designation', 'roll', 'class_name']);

        return $this->render('Home', [
            'sliders' => WebSlider::where('is_active', true)->orderBy('position')->orderBy('id')->get()
                ->map(fn ($s) => ['image' => self::img($s->image), 'caption' => $s->caption]),
            'events' => WebEvent::orderByDesc('event_date')->orderByDesc('id')->limit(max(1, (int) $this->web->get('web_events_count')))->get()
                ->map(fn ($e) => [
                    'title' => $e->title,
                    'url' => '/event/'.$e->slug,
                    'day' => Bn::digits($e->event_date->day),
                    'month' => Bn::month($e->event_date, true),
                    'year' => Bn::digits($e->event_date->year),
                ]),
            'tickers' => $this->tickers(),
            'messages' => WebMessage::where('show_on_home', true)->orderBy('position')->orderBy('id')->get()
                ->map(fn ($m) => ['heading' => $m->heading, 'photo' => self::img($m->photo), 'excerpt' => self::text($m->body, 600), 'url' => '/bani/'.$m->slug]),
            'governing' => $people->get('governing', collect())->take(4)->map($person)->values(),
            'harassment' => $people->get('harassment', collect())->take(4)->map($person)->values(),
            'cabinet' => $people->get('cabinet', collect())->take(3)->map($person)->values(),
            'teachers' => $this->employees('teacher')->take(20)->map(fn ($t) => [
                'name' => $t->name,
                'designation' => $t->designation,
                'photo' => self::img($t->photo),
                'url' => '/teachers/'.$t->id,
            ])->values(),
            'attendance' => $this->attendanceSummary(),
            'links' => [
                'students_corner' => $this->sd->linkItems('students_corner'),
                'important' => array_slice($this->sd->linkItems('important'), 0, 10),
                'services' => $this->sd->linkItems('services'),
                'logins' => $this->sd->linkItems('logins'),
                'corners' => collect(range(1, 4))->map(fn ($n) => [
                    'title' => $this->web->get("web_corner{$n}_title"),
                    'color' => $this->web->get("web_corner{$n}_color"),
                    'icon' => $this->web->url("web_corner{$n}_icon"),
                    'items' => $this->sd->linkItems("corner{$n}"),
                ])->filter(fn ($corner) => $corner['items'])->values(),
            ],
            'boardResults' => $this->boardResults(1),
            'hits' => $this->web->countVisit($newVisit),
            'today' => ['month' => Bn::month(now()), 'day' => Bn::digits(now()->day), 'year' => Bn::digits(now()->year)],
            'videos' => $this->homeVideos(),
            'photos' => $this->homePhotos(),
            'notices' => Notice::where('is_public', true)->orderByDesc('is_pinned')->orderByDesc('published_on')->orderByDesc('id')->limit(12)->get()
                ->map(fn (Notice $notice) => [
                    'title' => $notice->title,
                    'url' => '/notice/'.$notice->id,
                    'viewUrl' => '/notice/'.$notice->id,
                    'file' => WebUploads::url($notice->attachment),
                    'image' => null,
                    'day' => $notice->published_on ? Bn::digits($notice->published_on->day) : '',
                    'month' => $notice->published_on ? Bn::month($notice->published_on, true) : '',
                    'year' => $notice->published_on ? Bn::digits($notice->published_on->year) : '',
                ]),
            'downloads' => WebDownload::orderByDesc('published_on')->orderByDesc('id')->limit(8)->get()
                ->map(fn ($file) => ['title' => $file->title, 'url' => WebUploads::url($file->file) ?: '/downloads']),
            'scholarsTitle' => $this->pageTitle('web_title_scholars', WebPerson::GROUPS['scholar'][0]),
            'scholars' => WebPerson::where('group', 'scholar')->orderBy('position')->orderBy('id')->limit(24)->get()
                ->map(fn (WebPerson $person) => [
                    'name' => $person->name,
                    'designation' => $person->designation,
                    'category' => $person->category,
                    'period' => $person->period,
                    'class_name' => $person->class_name,
                    'photo' => self::img($person->photo),
                ]),
            'intro' => $this->homeIntro(),
            'paymentGateways' => app(PaymentGateways::class)->enabled(),
            'donateBanner' => self::img($this->web->get('t3_donate_banner') ?: null) ?: '/site/images/donate-banner.jpg',
        ]);
    }

    private function homePhotos(): Collection
    {
        return WebAlbum::with(['photos' => fn ($q) => $q->orderBy('position')->orderBy('id')])
            ->orderBy('position')->orderByDesc('id')->get()
            ->flatMap(function (WebAlbum $album) {
                $url = '/photo-gallery/'.$album->slug;
                if ($album->photos->isEmpty()) {
                    $src = self::img($album->cover);

                    return $src ? [['title' => $album->title, 'image' => $src, 'url' => $url]] : [];
                }

                return $album->photos->map(function (WebPhoto $photo) use ($album, $url) {
                    $src = self::img($photo->image);
                    if (! $src) {
                        return null;
                    }

                    return [
                        'title' => trim((string) $photo->caption) !== '' ? $photo->caption : $album->title,
                        'image' => $src,
                        'url' => $url,
                    ];
                })->filter();
            })->take(24)->values();
    }

    private function homeIntro(): ?array
    {
        $page = WebPage::where('is_active', true)
            ->where(fn ($query) => $query->whereNull('type')->orWhere('type', '!=', 'course'))
            ->orderByRaw("case when title like '%পরিচিতি%' or title like '%ইতিহাস%' then 0 else 1 end")
            ->orderBy('position')->orderBy('id')
            ->first();
        // Shared web_intro_* first; Theme 3 t3_intro_* kept as fallback for existing installs.
        $title = trim($this->web->get('web_intro_title')) ?: trim($this->web->get('t3_intro_title'));
        $body = trim($this->web->get('web_intro_body')) ?: trim($this->web->get('t3_intro_body'));
        $image = self::img($this->web->get('web_intro_image') ?: null)
            ?: self::img($this->web->get('t3_intro_image') ?: null)
            ?: ($page ? self::img($page->image) : null);
        if ($title === '' && $body === '' && ! $image && ! $page) {
            return null;
        }

        $text = $body !== '' ? $body : trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($page->body ?? ''))) ?? '');

        return [
            'title' => $title !== '' ? $title : ($page->title ?? 'বিদ্যালয় পরিচিতি'),
            'image' => $image,
            'excerpt' => mb_substr($text, 0, 700),
            'url' => $page ? '/page/'.$page->slug : '/page',
        ];
    }

    private function pageTitle(string $key, string $fallback): string
    {
        $value = trim($this->web->get($key));

        return $value !== '' ? $value : $fallback;
    }

    private function homeVideos(): Collection
    {
        return WebVideo::orderBy('position')->orderBy('id')->get()->map(function (WebVideo $video) {
            $id = $video->youtubeId();

            return [
                'title' => $video->title,
                'embed' => $id ? 'https://www.youtube.com/embed/'.$id : null,
                'url' => $video->url,
            ];
        })->filter(fn ($video) => $video['embed'] || $video['url'])->values();
    }

    /** Scrolling news: ticker links first, then pinned public notices. */
    private function tickers(): Collection
    {
        $links = collect($this->sd->linkItems('ticker'))->map(fn ($l) => ['title' => $l['title'], 'url' => $l['url']]);
        $notices = Notice::where('is_public', true)->where('is_pinned', true)->orderByDesc('published_on')->limit(10)->get()
            ->map(fn ($n) => ['title' => $n->title, 'url' => $this->noticeUrl($n)]);

        return $links->concat($notices)->values();
    }

    private function noticeUrl(Notice $notice): string
    {
        return $notice->attachment ? WebUploads::url($notice->attachment) : '/notice/'.$notice->id;
    }

    private function employees(string $group): Collection
    {
        return Employee::where('status', 'active')->where('web_group', $group)
            ->orderBy('web_position')->orderBy('name')->get();
    }

    /** Today's attendance: classes that took attendance today, and teacher / staff totals. */
    private function attendanceSummary(): array
    {
        $today = now()->toDateString();
        $present = ['present', 'late'];

        $byClass = Attendance::join('students', 'students.id', '=', 'attendances.student_id')
            ->whereDate('attendances.date', $today)
            ->selectRaw('students.school_class_id, sum(attendances.status in ("present", "late")) as present')
            ->groupBy('students.school_class_id')->pluck('present', 'students.school_class_id');
        $totals = Student::where('status', 'active')->selectRaw('school_class_id, count(*) as total')->groupBy('school_class_id')->pluck('total', 'school_class_id');

        $students = SchoolClass::whereIn('id', $byClass->keys())->orderBy('position')->get(['id', 'name'])->map(fn ($c) => [
            'class' => $c->name,
            'total' => Bn::digits($totals[$c->id] ?? 0),
            'present' => Bn::digits((int) $byClass[$c->id]),
        ])->values();

        $staff = function (string $group) use ($today, $present) {
            $ids = Employee::where('status', 'active')->where('web_group', $group)->pluck('id');
            $rows = StaffAttendance::whereIn('employee_id', $ids)->whereDate('date', $today)->pluck('status');

            return [
                'total' => $ids->count(),
                'present' => $rows->filter(fn ($s) => in_array($s, $present, true))->count(),
                'leave' => $rows->filter(fn ($s) => $s === 'leave')->count(),
                'absent' => $rows->filter(fn ($s) => $s === 'absent')->count(),
            ];
        };

        return ['date' => $today, 'date_bn' => Bn::digits($today), 'students' => $students, 'teachers' => $staff('teacher'), 'staff' => $staff('staff')];
    }

    /** Board exam results grouped by exam, newest years first. */
    private function boardResults(?int $years = null): Collection
    {
        return WebBoardResult::orderByDesc('year')->get()->groupBy('exam')
            ->map(fn ($rows, $exam) => [
                'exam' => $exam,
                'rows' => ($years ? $rows->take($years) : $rows)->map(fn ($r) => [
                    'year' => $r->year,
                    'cells' => [$r->examinees, $r->passed, $r->a_plus, $r->a, $r->a_minus, $r->b, $r->c, $r->d, $r->f],
                    'percent' => $r->examinees ? rtrim(rtrim(number_format($r->passed * 100 / $r->examinees, 2), '0'), '.').'%' : '0%',
                ])->values(),
            ])->values();
    }

    public function notices(): Response
    {
        $notices = Notice::where('is_public', true)->orderByDesc('is_pinned')->orderByDesc('published_on')->orderByDesc('id')->limit(1000)->get();

        return $this->render('Notices', [
            'notices' => $notices->map(fn ($n) => [
                'title' => $n->title,
                'category' => (string) $n->category,
                'date' => $n->published_on?->toDateString(),
                'displayDate' => Bn::longDate($n->published_on),
                'viewUrl' => '/notice/'.$n->id,
                'file' => WebUploads::url($n->attachment),
            ]),
            'categories' => $notices->pluck('category')->filter()->unique()->sort()->values(),
        ], $this->pageTitle('web_page_title_notices', 'বিজ্ঞপ্তি'));
    }

    public function notice(Notice $notice): Response
    {
        abort_unless($notice->is_public, 404);

        return $this->render('Page', ['page' => [
            'title' => $notice->title,
            'image' => null,
            'body' => nl2br(e((string) $notice->body), false),
            'date' => Bn::longDate($notice->published_on),
            'file' => WebUploads::url($notice->attachment),
        ]], $notice->title);
    }

    private static function eventCard(WebEvent $e): array
    {
        return [
            'title' => $e->title,
            'url' => '/event/'.$e->slug,
            'month' => Bn::month($e->event_date, true),
            'day' => Bn::digits($e->event_date->day),
            'year' => Bn::digits($e->event_date->year),
            'excerpt' => self::text($e->body, 110),
            'image' => self::img($e->image),
        ];
    }

    public function events(): Response
    {
        $events = WebEvent::orderByDesc('event_date')->orderByDesc('id')->paginate(12);

        return $this->render('Events', [
            'events' => collect($events->items())->map(fn ($e) => self::eventCard($e)),
            'page' => $events->currentPage(),
            'lastPage' => $events->lastPage(),
        ], $this->pageTitle('web_page_title_events', 'ইভেন্ট'));
    }

    public function event(WebEvent $event): Response
    {
        return $this->render('Event', [
            'event' => self::eventCard($event) + [
                'date' => $event->event_date->format('F j, Y'),
                'body' => (string) $event->body,
                'image' => self::img($event->image),
            ],
            'related' => WebEvent::whereKeyNot($event->id)->orderByDesc('event_date')->limit(5)->get()->map(fn ($e) => self::eventCard($e)),
        ], $event->title);
    }

    public function teachers(): Response
    {
        return $this->render('Teachers', [
            'teachers' => $this->employees('teacher')->map(fn ($t) => [
                'name' => $t->name,
                'phone' => (string) ($t->phone ?: ''),
                'designation' => (string) $t->designation,
                'photo' => self::img($t->photo),
                'url' => '/teachers/'.$t->id,
            ]),
        ], $this->pageTitle('web_page_title_teachers', 'শিক্ষক মণ্ডলী'));
    }

    public function staff(): Response
    {
        return $this->render('People', [
            'heading' => 'কর্মকর্তা কর্মচারী বৃন্দ',
            'people' => $this->employees('staff')->map(fn ($e) => [
                'name' => $e->name,
                'designation' => $e->designation,
                'phone' => $e->phone,
                'email' => $e->email,
                'address' => $e->address,
                'note' => $e->bio,
                'photo' => self::img($e->photo),
            ]),
        ], 'কর্মকর্তা কর্মচারী বৃন্দ');
    }

    public function teacher(Employee $employee): Response
    {
        abort_if($employee->web_group === 'hidden' || $employee->status !== 'active', 404);

        $row = fn (string $icon, string $label, $value) => filled($value) ? ['icon' => $icon, 'label' => $label, 'value' => (string) $value] : null;

        return $this->render('Teacher', [
            'person' => [
                'name' => $employee->name,
                'photo' => self::img($employee->photo),
                'bio' => $employee->bio,
                'qualification' => $employee->qualification,
                'personal' => array_values(array_filter([
                    $row('fa-star', 'Designation', $employee->designation),
                    $row('fa-adjust', 'Name', $employee->name),
                    $row('fa-mobile-phone', 'Mobile', $employee->phone),
                    $row('fa-feed', 'Email', $employee->email),
                    $row('fa-home', 'Present Address', $employee->address),
                ])),
                'teaching' => array_values(array_filter([
                    $row('fa-bank', 'Department', $employee->department),
                    $row('fa-bars', 'Designation role', $employee->web_group === 'staff' ? 'staff' : 'teacher'),
                    $row('fa-heart', 'Specialist Area', $employee->designation),
                    $row('fa-clock-o', 'Joining Date', $employee->joined_on?->toDateString()),
                ])),
            ],
        ], $employee->name);
    }

    public function people(string $group): Response
    {
        abort_unless(isset(WebPerson::GROUPS[$group]), 404);

        $people = WebPerson::where('group', $group)->orderBy('position')->orderBy('id')->get()->map(fn ($p) => [
            'name' => $p->name,
            'designation' => $p->designation,
            'category' => $p->category,
            'phone' => $p->phone,
            'email' => $p->email,
            'address' => $p->address,
            'note' => $p->note,
            'period' => $p->period,
            'roll' => $p->roll,
            'class_name' => $p->class_name,
            'photo' => self::img($p->photo),
        ]);
        $title = WebPerson::GROUPS[$group][0];
        if ($group === 'scholar') {
            $title = $this->pageTitle('web_page_title_scholars', $title);
        }

        if ($group === 'scholar') {
            return $this->render('Scholars', ['heading' => $title, 'people' => $people], $title);
        }

        if ($group === 'cabinet') {
            return $this->render('Cabinet', ['heading' => $title, 'people' => $people], $title);
        }

        return $this->render('People', ['heading' => $title, 'people' => $people], $title);
    }

    public function message(WebMessage $message): Response
    {
        return $this->render('Message', ['message' => [
            'heading' => $message->heading,
            'name' => $message->name,
            'photo' => self::img($message->photo),
            'body' => (string) $message->body,
        ]], $message->heading);
    }

    public function page(WebPage $page): Response
    {
        abort_unless($page->is_active, 404);

        if ($page->type === 'course') {
            return $this->render('Course', ['course' => [
                'title' => $page->title,
                'body' => (string) $page->body,
                'price' => $page->price,
                'image' => self::img($page->image),
            ]], $page->title);
        }

        return $this->render('Page', ['page' => [
            'title' => $page->title,
            'image' => self::img($page->image),
            'body' => (string) $page->body,
        ]], $page->title);
    }

    public function courses(): Response
    {
        return $this->render('Courses', [
            'courses' => WebPage::where('type', 'course')->where('is_active', true)->orderBy('position')->orderBy('id')->get()->map(fn ($c) => [
                'title' => $c->title,
                'url' => '/page/'.$c->slug,
                'image' => self::img($c->image),
                'price' => $c->price,
            ]),
        ], $this->pageTitle('web_page_title_courses', 'আমাদের কোর্স'));
    }

    public function albums(): Response
    {
        $site = app(SiteSettings::class);
        if ($site->get('frontend_theme') === '4') {
            $photos = Theme4Photo::query()->where('is_active', true)->orderBy('position')->orderBy('id')->get()
                ->map(fn (Theme4Photo $photo) => [
                    'title' => $photo->title,
                    'image' => self::img($photo->image),
                    'created' => optional($photo->created_at)->format('Y-m-d') ?? '',
                    'updated' => optional($photo->updated_at)->format('Y-m-d') ?? '',
                ])->filter(fn ($photo) => $photo['image'])->values();

            return $this->render('Albums', [
                'photos' => $photos,
                'albums' => [],
            ], $this->pageTitle('web_page_title_albums', 'ফটো গ্যালারী'));
        }

        $albums = WebAlbum::with(['photos' => fn ($q) => $q->orderBy('position')->orderBy('id')])->orderBy('position')->orderByDesc('id')->get();

        $photos = $albums->flatMap(function ($album) {
            $card = function ($title, $image, $model) {
                $src = self::img($image);
                if (! $src) {
                    return null;
                }

                return [
                    'title' => $title,
                    'image' => $src,
                    'created' => optional($model->created_at)->format('Y-m-d') ?? '',
                    'updated' => optional($model->updated_at)->format('Y-m-d') ?? '',
                ];
            };

            if ($album->photos->isEmpty()) {
                return array_filter([$card($album->title, $album->cover, $album)]);
            }

            return $album->photos->map(fn ($photo) => $card(
                trim((string) $photo->caption) !== '' ? $photo->caption : $album->title,
                $photo->image,
                $photo,
            ))->filter()->values();
        })->values();

        return $this->render('Albums', [
            'photos' => $photos,
            'albums' => $albums->map(fn ($album) => [
                'title' => $album->title,
                'url' => '/photo-gallery/'.$album->slug,
                'image' => self::img($album->cover) ?: self::img(optional($album->photos->first())->image),
                'count' => $album->photos->count() ?: ($album->cover ? 1 : 0),
            ])->filter(fn ($album) => $album['image'] || $album['count'])->values(),
        ], $this->pageTitle('web_page_title_albums', 'ফটো গ্যালারী'));
    }

    public function album(WebAlbum $album): Response
    {
        $photos = $album->photos()->orderBy('position')->orderBy('id')->get();

        return $this->render('Album', [
            'album' => [
                'id' => $album->id,
                'title' => $album->title,
                'count' => Bn::digits($photos->count()),
                'photos' => $photos->values()->map(fn ($p, $i) => [
                    'image' => self::img($p->image),
                    'caption' => (string) $p->caption,
                    'number' => Bn::digits($i + 1).'/'.Bn::digits($photos->count()),
                ]),
            ],
        ], $album->title);
    }

    /** @return Collection<string, Collection<int, WebVideo>> */
    private function videoAlbums(): Collection
    {
        return WebVideo::orderBy('position')->orderByDesc('id')->get()->groupBy(fn ($v) => $v->album ?: 'ভিডিও');
    }

    private static function youtubeId(string $url): ?string
    {
        return preg_match('~(?:youtu\.be/|v=|embed/|shorts/)([\w-]{11})~', $url, $m) ? $m[1] : null;
    }

    public function videos(): Response
    {
        $site = app(SiteSettings::class);
        if ($site->get('frontend_theme') === '2') {
            $videos = Theme2Video::query()->where('is_active', true)->orderBy('position')->orderBy('id')->get()
                ->map(function (Theme2Video $video) {
                    $id = $video->youtubeId();

                    return [
                        'title' => $video->title,
                        'embed' => $id ? 'https://www.youtube.com/embed/'.$id : null,
                        'url' => $video->url,
                    ];
                })->filter(fn ($video) => $video['embed'] || $video['url'])->values();

            return $this->render('Videos', [
                'videos' => $videos,
            ], $this->pageTitle('web_page_title_videos', 'ভিডিও গ্যালারী'));
        }

        if ($site->get('frontend_theme') === '4') {
            $videos = Theme4Video::query()->where('is_active', true)->orderBy('position')->orderBy('id')->get()
                ->map(function (Theme4Video $video) {
                    $id = $video->youtubeId();

                    return [
                        'title' => $video->title,
                        'embed' => $id ? 'https://www.youtube.com/embed/'.$id : null,
                        'url' => $video->url,
                    ];
                })->filter(fn ($video) => $video['embed'] || $video['url'])->values();

            return $this->render('Videos', [
                'videos' => $videos,
            ], $this->pageTitle('web_page_title_videos', 'ভিডিও গ্যালারী'));
        }

        $videos = $this->homeVideos();

        return $this->render('Videos', [
            'videos' => $videos,
        ], $this->pageTitle('web_page_title_videos', 'ভিডিও গ্যালারী'));
    }

    public function videoAlbum(string $album): Response
    {
        $videos = $this->videoAlbums()->get($album);
        abort_unless($videos, 404);

        return $this->render('VideoAlbum', [
            'title' => $album,
            'videos' => $videos->map(fn ($v) => [
                'title' => $v->title,
                'embed' => ($id = self::youtubeId($v->url)) ? "https://www.youtube.com/embed/{$id}" : null,
                'url' => $v->url,
            ])->values(),
        ], $album);
    }

    public function downloads(): Response
    {
        return $this->render('Downloads', [
            'files' => WebDownload::orderByDesc('published_on')->orderByDesc('id')->limit(500)->get()
                ->map(fn ($f) => ['title' => $f->title, 'url' => WebUploads::url($f->file)]),
        ], $this->pageTitle('web_page_title_downloads', 'ডাউনলোড'));
    }

    public function routine(Request $request): Response
    {
        $classes = SchoolClass::orderBy('position')->get(['id', 'name']);
        $classId = (int) $request->query('class', 0) ?: (int) Routine::query()->value('school_class_id');
        $days = ['রবিবার', 'সোমবার', 'মঙ্গলবার', 'বুধবার', 'বৃহস্পতিবার', 'শুক্রবার', 'শনিবার'];

        $periods = $classId ? Routine::with(['subject:id,name', 'section:id,name', 'employee:id,name'])->where('school_class_id', $classId)
            ->orderByRaw('(day + 1) % 7')->orderBy('starts_at')->get()->map(fn ($r) => [
                'day' => $days[$r->day] ?? '',
                'time' => Carbon::parse($r->starts_at)->format('h:i A').' - '.Carbon::parse($r->ends_at)->format('h:i A'),
                'subject' => $r->subject?->name,
                'section' => $r->section?->name,
                'teacher' => $r->employee?->name,
                'room' => $r->room,
            ]) : collect();

        $files = WebDownload::where(fn ($q) => $q->where('category', 'like', '%রুটিন%')->orWhere('category', 'like', '%routine%'))
            ->orderByDesc('published_on')->limit(50)->get();

        return $this->render('Routine', [
            'files' => $files->map(fn ($f) => ['title' => $f->title, 'date' => $f->published_on?->format('d-m-Y'), 'url' => WebUploads::url($f->file)]),
            'classes' => $classes,
            'classId' => $classId,
            'periods' => $periods,
        ], $this->pageTitle('web_page_title_routine', 'রুটিন'));
    }

    /** Holidays grouped by title into runs of consecutive dates; the day count skips Fridays. */
    public function holidays(): Response
    {
        $year = (int) request()->query('year', now()->year);
        $rows = [];

        foreach (Holiday::whereYear('date', $year)->orderBy('date')->get() as $h) {
            $last = array_key_last($rows);
            if ($last !== null && $rows[$last]['title'] === $h->title && $rows[$last]['to']->copy()->addDay()->isSameDay($h->date)) {
                $rows[$last]['to'] = $h->date->copy();
                $rows[$last]['dates'][] = $h->date->copy();
            } else {
                $rows[] = ['title' => $h->title, 'from' => $h->date->copy(), 'to' => $h->date->copy(), 'dates' => [$h->date->copy()]];
            }
        }

        $rows = collect($rows)->map(fn ($r) => [
            'title' => $r['title'],
            'from' => $r['from']->format('j F, Y - l'),
            'to' => $r['from']->isSameDay($r['to']) ? null : $r['to']->format('j F, Y - l'),
            'days' => collect($r['dates'])->reject(fn ($d) => $d->isFriday())->count(),
        ]);

        $years = Holiday::query()
            ->selectRaw('YEAR(date) as y')->distinct()->orderByDesc('y')->pluck('y')
            ->map(fn ($y) => (int) $y)->values();
        if ($years->isEmpty() || ! $years->contains($year)) {
            $years = $years->prepend($year)->unique()->sortDesc()->values();
        }

        return $this->render('Holidays', [
            'year' => $year,
            'years' => $years,
            'rows' => $rows,
            'total' => (string) $rows->sum('days'),
        ], $this->pageTitle('web_page_title_holidays', 'ছুটির তালিকা'));
    }

    public function transport(): Response
    {
        return $this->render('Transport', [
            'routes' => TransportRoute::orderBy('name')->get(['name', 'vehicle_no', 'driver_name', 'driver_phone', 'fare']),
        ], $this->pageTitle('web_page_title_transport', 'পরিবহন'));
    }

    public function result(): Response
    {
        $exams = Exam::with(['schoolClass:id,name', 'academicSession:id,name'])->where('is_public', true)->where('is_published', true)
            ->orderByDesc('published_at')->orderByDesc('id')->limit(200)->get();

        return $this->render('Result', [
            'exams' => $exams->map(fn ($e) => [
                'class' => $e->schoolClass?->name ?? 'সকল',
                'section' => 'সকল',
                'shift' => 'সকল',
                'year' => $e->academicSession?->name ?? $e->starts_on?->format('Y'),
                'name' => $e->name,
                'url' => '/results/public?exam_id='.$e->id,
            ]),
        ], $this->web->get('web_tab_result_label') ?: 'ফলাফল');
    }

    public function boardResultsPage(): Response
    {
        return $this->render('BoardResults', ['boardResults' => $this->boardResults()], $this->web->get('web_title_results'));
    }

    public function links(): Response
    {
        $links = app(SiteSettings::class)->get('frontend_theme') === '2'
            ? $this->sd->importantLinks()
            : $this->sd->linkItems('important');

        return $this->render('Links', ['links' => $links], $this->pageTitle('web_page_title_links', 'সকল গুরুত্বপূর্ণ লিঙ্ক'));
    }

    public function students(Request $request): Response
    {
        abort_unless($this->web->on('web_show_students'), 404);

        $filters = [
            'name' => trim((string) $request->query('name', '')),
            'session' => (int) $request->query('session', 0) ?: null,
            'class' => (int) $request->query('class', 0) ?: null,
            'section' => (int) $request->query('section', 0) ?: null,
        ];

        $students = Student::with(['schoolClass:id,name', 'academicSession:id,name'])->where('status', 'active')
            ->when($filters['name'] !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', '%'.addcslashes($filters['name'], '%_\\').'%')->orWhere('name_bn', 'like', '%'.addcslashes($filters['name'], '%_\\').'%')))
            ->when($filters['session'], fn ($w, $v) => $w->where('academic_session_id', $v))
            ->when($filters['class'], fn ($w, $v) => $w->where('school_class_id', $v))
            ->when($filters['section'], fn ($w, $v) => $w->where('section_id', $v))
            ->orderBy('school_class_id')->orderByRaw('CAST(roll_no AS UNSIGNED)')
            ->paginate(40, ['id', 'name', 'name_bn', 'photo', 'school_class_id', 'academic_session_id', 'roll_no'])->withQueryString();

        return $this->render('Students', [
            'students' => collect($students->items())->map(fn ($s) => [
                'name' => $s->name_bn ?: $s->name,
                'photo' => $s->photoUrl(),
                'roll' => $s->roll_no,
                'class' => $s->schoolClass?->name,
                'session' => $s->academicSession?->name,
                'url' => '/student/'.$s->id,
            ]),
            'page' => $students->currentPage(),
            'lastPage' => $students->lastPage(),
            'total' => $students->total(),
            'filters' => $filters,
            'options' => [
                'sessions' => AcademicSession::orderByDesc('id')->get(['id', 'name']),
                'classes' => SchoolClass::orderBy('position')->get(['id', 'name']),
                'sections' => Section::orderBy('name')->get(['id', 'name']),
            ],
        ], $this->pageTitle('web_page_title_students', 'ছাত্র-ছাত্রী'));
    }

    public function student(Student $student): Response
    {
        abort_unless($this->web->on('web_show_students') && $student->status === 'active', 404);

        $student->load(['schoolClass:id,name', 'section:id,name', 'academicSession:id,name', 'shift:id,name', 'group:id,name']);

        return $this->render('Student', ['student' => [
            'name' => $student->name_bn ?: $student->name,
            'photo' => $student->photoUrl(),
            'info' => [
                'সাল' => $student->academicSession?->name,
                'শ্রেণী' => $student->schoolClass?->name,
                'শিফট' => $student->shift?->name,
                'গ্রুপ' => $student->group?->name,
                'সেকশন' => $student->section?->name,
                'রোল' => $student->roll_no,
            ],
            'family' => [
                'পিতার নাম' => $student->father_name,
                'মাতার নাম' => $student->mother_name,
            ],
        ]], $student->name_bn ?: $student->name);
    }

    public function attendance(Request $request): Response
    {
        $date = $request->date('date') ?? now();
        $classId = (int) $request->query('class', 0) ?: null;

        $rows = Attendance::join('students', 'students.id', '=', 'attendances.student_id')
            ->whereDate('attendances.date', $date->toDateString())
            ->when($classId, fn ($q, $v) => $q->where('students.school_class_id', $v))
            ->selectRaw('students.school_class_id, students.section_id, count(*) as total, sum(attendances.status in ("present", "late")) as present, sum(attendances.status = "absent") as absent')
            ->groupBy('students.school_class_id', 'students.section_id')->get();

        $classes = SchoolClass::orderBy('position')->get(['id', 'name']);
        $sections = Section::pluck('name', 'id');

        return $this->render('Attendance', [
            'rows' => $rows->sortBy(fn ($r) => $classes->search(fn ($c) => $c->id === $r->school_class_id))->values()->map(fn ($r) => [
                'class' => $classes->firstWhere('id', $r->school_class_id)?->name,
                'section' => $sections[$r->section_id] ?? '',
                'total' => (int) $r->total,
                'present' => (int) $r->present,
                'absent' => (int) $r->absent,
            ]),
            'classes' => $classes,
            'filters' => ['class' => $classId, 'date' => $date->toDateString()],
        ], $this->pageTitle('web_page_title_attendance', 'উপস্থিতি'));
    }

    public function contact(): Response
    {
        $map = $this->web->get('web_map_embed');
        if (preg_match('~src="([^"]+)"~', $map, $m)) {
            $map = $m[1];
        }

        return $this->render('Contact', ['map' => str_starts_with($map, 'https://') ? $map : null], $this->pageTitle('web_page_title_contact', 'যোগাযোগ'));
    }

    public function sendContact(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:160',
            'message' => 'required|string|max:5000',
        ]);

        WebContactMessage::create($data + ['ip' => $request->ip()]);

        return back()->with('success', 'আপনার বার্তা পাঠানো হয়েছে। ধন্যবাদ!');
    }

    public function admitCard(Request $request): Response
    {
        $exams = Exam::query()->where('is_public', true)->orderByDesc('id')->limit(100)->get();
        $examId = (int) $request->query('exam');
        $uid = trim((string) $request->query('uid', ''));
        $error = null;
        $admit = null;

        if ($examId && $uid !== '') {
            $exam = $exams->firstWhere('id', $examId);
            $student = $this->lookupStudent($uid);
            if (! $exam || ! $student || ($exam->school_class_id && (int) $exam->school_class_id !== (int) $student->school_class_id)) {
                $error = 'এই পরীক্ষা ও রেজিস্টার নম্বরের জন্য এডমিট কার্ড পাওয়া যায়নি।';
            } else {
                $exam->loadMissing(['academicSession:id,name', 'routines' => fn ($q) => $q->with('subject:id,name')->orderBy('exam_date')->orderBy('starts_at')]);
                $admit = [
                    'exam' => $exam->name,
                    'session' => (string) ($exam->academicSession?->name ?? ''),
                    'starts_on' => $exam->starts_on?->format('d/m/Y'),
                    'ends_on' => $exam->ends_on?->format('d/m/Y'),
                    'student' => $this->publicStudent($student),
                    'routines' => $exam->routines->map(fn ($row) => [
                        'subject' => $row->subject?->name,
                        'date' => $row->exam_date?->format('d/m/Y'),
                        'time' => trim(substr((string) $row->starts_at, 0, 5).($row->ends_at ? ' – '.substr((string) $row->ends_at, 0, 5) : '')),
                    ])->values(),
                ];
            }
        }

        return $this->render('AcademicForm', [
            'subtitle' => 'পরীক্ষা ও রেজিস্টার নম্বর দিয়ে এডমিট কার্ড দেখুন।',
            'action' => '/admit-card',
            'fields' => [
                ['key' => 'exam', 'label' => 'পরীক্ষা', 'type' => 'select', 'options' => $exams->map(fn (Exam $exam) => ['value' => (string) $exam->id, 'label' => $exam->name])->values()],
                ['key' => 'uid', 'label' => 'রেজিস্টার নম্বর', 'type' => 'text', 'placeholder' => 'স্টুডেন্ট আইডি'],
            ],
            'values' => ['exam' => $examId ? (string) $examId : '', 'uid' => $uid],
            'error' => $error,
            'admit' => $admit,
            'certificate' => null,
        ], 'এডমিট কার্ড');
    }

    public function certificateLookup(Request $request): Response
    {
        $kinds = [
            ['value' => 'character', 'label' => 'প্রশংসাপত্র'],
            ['value' => 'tc', 'label' => 'ছাড়পত্র'],
            ['value' => 'certificate', 'label' => 'সার্টিফিকেট'],
        ];
        $kind = (string) $request->query('kind', '');
        $uid = trim((string) $request->query('uid', ''));
        $error = null;
        $certificate = null;

        if ($kind !== '' && $uid !== '') {
            $student = $this->lookupStudent($uid);
            $label = collect($kinds)->firstWhere('value', $kind)['label'] ?? null;
            if (! $student || ! $label) {
                $error = 'এই রেজিস্টার নম্বরের জন্য সার্টিফিকেট পাওয়া যায়নি।';
            } else {
                $person = $this->publicStudent($student);
                $learner = $student->gender === 'female' ? 'ছাত্রী' : 'ছাত্র';
                $certificate = [
                    'school' => $this->publicSchoolName(),
                    'title' => $label,
                    'student' => $person,
                    'body' => match ($kind) {
                        'tc' => "এই মর্মে প্রত্যয়ন করা যাচ্ছে যে {$person['name']}, পিতা {$person['father']}, {$person['class_name']} শ্রেণির {$learner}। সে এই প্রতিষ্ঠান থেকে ছাড়পত্র নিয়েছে।",
                        'certificate' => "এই সার্টিফিকেট প্রদান করা হলো যে {$person['name']}, পিতা {$person['father']}, {$person['class_name']} শ্রেণির নিয়মিত {$learner}।",
                        default => "এই মর্মে প্রত্যয়ন করা যাচ্ছে যে {$person['name']}, পিতা {$person['father']}, {$person['class_name']} শ্রেণির {$learner}। আমার জানামতে সে চরিত্রে ভালো ও অধ্যবসায়ী।",
                    },
                ];
            }
        }

        return $this->render('AcademicForm', [
            'subtitle' => 'সার্টিফিকেটের ধরন ও রেজিস্টার নম্বর দিয়ে প্রত্যয়নপত্র দেখুন।',
            'action' => '/certificate',
            'fields' => [
                ['key' => 'kind', 'label' => 'সার্টিফিকেট', 'type' => 'select', 'options' => $kinds],
                ['key' => 'uid', 'label' => 'রেজিস্টার নম্বর', 'type' => 'text', 'placeholder' => 'স্টুডেন্ট আইডি'],
            ],
            'values' => ['kind' => $kind, 'uid' => $uid],
            'error' => $error,
            'admit' => null,
            'certificate' => $certificate,
        ], 'সার্টিফিকেট');
    }

    private function lookupStudent(string $uid): ?Student
    {
        return Student::with(['schoolClass:id,name', 'section:id,name', 'academicSession:id,name'])
            ->where('student_uid', $uid)
            ->where('status', 'active')
            ->first();
    }

    private function publicStudent(Student $student): array
    {
        return [
            'name' => $student->name_bn ?: $student->name,
            'uid' => (string) $student->student_uid,
            'father' => (string) ($student->father_name ?: '—'),
            'class_name' => (string) ($student->schoolClass?->name ?: '—'),
            'section_name' => (string) ($student->section?->name ?: ''),
            'roll_no' => $student->roll_no === null ? '' : (string) $student->roll_no,
            'session' => (string) ($student->academicSession?->name ?: ''),
            'photo_url' => $student->photoUrl(),
        ];
    }

    private function publicSchoolName(): string
    {
        $site = app(\App\Services\SiteSettings::class);
        if ($site->get('frontend_theme') === '2') {
            $name = trim((string) $site->get('t2_name'));

            return $name !== '' ? $name : Theme2Demo::all()['name'];
        }
        if ($site->get('frontend_theme') === '3') {
            $name = trim((string) $site->get('t3_name'));

            return $name !== '' ? $name : $this->web->schoolName();
        }

        return $this->web->schoolName();
    }
}
