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
use App\Models\WebAlbum;
use App\Models\WebBoardResult;
use App\Models\WebContactMessage;
use App\Models\WebDownload;
use App\Models\WebEvent;
use App\Models\WebLink;
use App\Models\WebMenu;
use App\Models\WebMessage;
use App\Models\WebPage;
use App\Models\WebPerson;
use App\Models\WebPhoto;
use App\Models\WebSlider;
use App\Models\WebVideo;

/** List + form screens for the public website content (same format as {@see SchoolResources}). */
class WebsiteResources
{
    private const ADMIN = ['admin'];

    private const IMAGE = 'nullable|image|max:8192';

    private const HTML_HINT = 'Plain text or HTML (paragraphs, lists, tables, <img>, <iframe>...).';

    private static function options(array $pairs): array
    {
        return collect($pairs)->map(fn ($label, $value) => ['value' => (string) $value, 'label' => $label])->values()->all();
    }

    private static function base(string $title, string $one, string $description, string $model): array
    {
        return [
            'title' => $title,
            'one' => $one,
            'description' => $description,
            'group' => 'Website',
            'model' => $model,
            'view' => self::ADMIN,
            'manage' => self::ADMIN,
        ];
    }

    private static function position(): array
    {
        return ['key' => 'position', 'label' => 'Order', 'type' => 'number', 'rules' => 'required|integer|min:0|max:9999', 'default' => 0, 'hint' => 'Smaller numbers are shown first.'];
    }

    public static function peopleGroups(): array
    {
        return collect(WebPerson::GROUPS)->map(fn ($g) => $g[0])->all();
    }

    public static function all(): array
    {
        $peopleGroups = self::options(self::peopleGroups());
        $linkGroups = self::options(WebLink::GROUPS);
        $pageTypes = self::options(['page' => 'Page', 'course' => 'Course']);

        return [
            'web-menus' => [
                ...self::base('Website menu (সাইট মেনু)', 'menu item', 'Main navigation of the website (home side menu + top bar). Leave "Parent" empty for a top-level item. Edit titles, links, order and submenus here — they are not Website settings labels.', WebMenu::class),
                'search' => ['title', 'url'],
                'order' => [['parent_id', 'asc'], ['position', 'asc'], ['id', 'asc']],
                'filters' => [['key' => 'parent_id', 'label' => 'All levels', 'source' => 'web_menu_parents']],
                'columns' => [
                    ['key' => 'title', 'label' => 'Title', 'primary' => true],
                    ['key' => 'parent_id', 'label' => 'Parent', 'type' => 'lookup', 'source' => 'web_menu_parents', 'empty' => 'Top level'],
                    ['key' => 'url', 'label' => 'Link'],
                    ['key' => 'position', 'label' => 'Order', 'type' => 'number'],
                    ['key' => 'is_active', 'label' => 'Visible', 'type' => 'bool'],
                ],
                'fields' => [
                    ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'rules' => 'required|string|max:120'],
                    ['key' => 'parent_id', 'label' => 'Parent', 'type' => 'select', 'source' => 'web_menu_parents', 'blank' => 'Top level', 'rules' => 'nullable|exists:web_menus,id'],
                    ['key' => 'url', 'label' => 'Link', 'type' => 'text', 'rules' => 'nullable|string|max:500', 'wide' => true, 'hint' => 'e.g. /notice, /page/বিদ্যালয়-পরিচিতি or https://... Leave empty for a dropdown heading.'],
                    self::position(),
                    ['key' => 'new_tab', 'label' => 'Open in a new tab', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => false],
                    ['key' => 'hide_on_top', 'label' => 'Hide in the top menu bar', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => false, 'hint' => 'Still shown in the home page side menu and the mobile menu.'],
                    ['key' => 'is_active', 'label' => 'Visible', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => true],
                ],
                'check' => fn (array $data, $record) => $record && ($data['parent_id'] ?? null) == $record->id ? ['parent_id' => 'An item cannot be its own parent.'] : null,
            ],

            'web-sliders' => [
                ...self::base('Home slider', 'slide', 'Pictures that rotate at the top of the home page.', WebSlider::class),
                'search' => ['caption'],
                'order' => [['position', 'asc'], ['id', 'asc']],
                'columns' => [
                    ['key' => 'image', 'label' => 'Image', 'type' => 'image'],
                    ['key' => 'caption', 'label' => 'Caption', 'primary' => true],
                    ['key' => 'position', 'label' => 'Order', 'type' => 'number'],
                    ['key' => 'is_active', 'label' => 'Visible', 'type' => 'bool'],
                ],
                'fields' => [
                    ['key' => 'image', 'label' => 'Image', 'type' => 'image', 'rules' => 'required|image|max:8192', 'wide' => true, 'hint' => 'Wide picture, about 1000 × 400 px.'],
                    ['key' => 'caption', 'label' => 'Caption', 'type' => 'text', 'rules' => 'nullable|string|max:200', 'wide' => true],
                    ['key' => 'url', 'label' => 'Link (optional)', 'type' => 'text', 'rules' => 'nullable|string|max:500'],
                    self::position(),
                    ['key' => 'is_active', 'label' => 'Visible', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => true],
                ],
            ],

            'web-messages' => [
                ...self::base('Messages (বাণী)', 'message', 'Messages from the head teacher, chairman and others. Shown on the home page and on their own page.', WebMessage::class),
                'search' => ['heading', 'name', 'body'],
                'order' => [['position', 'asc'], ['id', 'asc']],
                'columns' => [
                    ['key' => 'photo', 'label' => 'Photo', 'type' => 'image'],
                    ['key' => 'heading', 'label' => 'Heading', 'primary' => true],
                    ['key' => 'name', 'label' => 'Name'],
                    ['key' => 'position', 'label' => 'Order', 'type' => 'number'],
                    ['key' => 'show_on_home', 'label' => 'Home page', 'type' => 'bool'],
                ],
                'fields' => [
                    ['key' => 'heading', 'label' => 'Heading', 'type' => 'text', 'rules' => 'required|string|max:160', 'hint' => 'e.g. প্রধান শিক্ষকের বাণী'],
                    ['key' => 'name', 'label' => 'Name', 'type' => 'text', 'rules' => 'required|string|max:120'],
                    ['key' => 'designation', 'label' => 'Designation', 'type' => 'text', 'rules' => 'nullable|string|max:120'],
                    ['key' => 'photo', 'label' => 'Photo', 'type' => 'image', 'rules' => self::IMAGE],
                    ['key' => 'body', 'label' => 'Message', 'type' => 'html', 'rules' => 'required|string|max:100000', 'hint' => self::HTML_HINT],
                    ['key' => 'slug', 'label' => 'URL name (optional)', 'type' => 'text', 'rules' => 'nullable|string|max:150', 'hint' => 'Made from the heading when empty.'],
                    self::position(),
                    ['key' => 'show_on_home', 'label' => 'Show on the home page', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => true, 'wide' => true],
                ],
            ],

            'web-pages' => [
                ...self::base('Pages & courses', 'page', 'Free pages (school history, rules, clubs, fees...) and courses. Link a page from the menu as /page/<url name>.', WebPage::class),
                'search' => ['title', 'slug', 'body'],
                'order' => [['type', 'asc'], ['position', 'asc'], ['id', 'asc']],
                'filters' => [['key' => 'type', 'label' => 'Pages & courses', 'options' => $pageTypes]],
                'columns' => [
                    ['key' => 'title', 'label' => 'Title', 'primary' => true],
                    ['key' => 'type', 'label' => 'Type', 'type' => 'badge', 'options' => $pageTypes],
                    ['key' => 'slug', 'label' => 'URL name'],
                    ['key' => 'is_active', 'label' => 'Published', 'type' => 'bool'],
                ],
                'fields' => [
                    ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'rules' => 'required|string|max:190', 'wide' => true],
                    ['key' => 'type', 'label' => 'Type', 'type' => 'select', 'rules' => 'required|in:page,course', 'default' => 'page', 'options' => $pageTypes],
                    ['key' => 'slug', 'label' => 'URL name (optional)', 'type' => 'text', 'rules' => 'nullable|string|max:150', 'hint' => 'Made from the title when empty.'],
                    ['key' => 'image', 'label' => 'Image', 'type' => 'image', 'rules' => self::IMAGE],
                    ['key' => 'price', 'label' => 'Price (courses)', 'type' => 'text', 'rules' => 'nullable|string|max:60', 'hint' => 'e.g. ১৪০০ — shown as ৳১৪০০.'],
                    self::position(),
                    ['key' => 'body', 'label' => 'Content', 'type' => 'html', 'rules' => 'nullable|string|max:200000', 'hint' => self::HTML_HINT],
                    ['key' => 'is_active', 'label' => 'Published', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => true, 'wide' => true],
                ],
            ],

            'web-events' => [
                ...self::base('Events', 'event', 'School events. The latest ones appear in "সাম্প্রতিক কার্যক্রম" on the home page.', WebEvent::class),
                'search' => ['title', 'body'],
                'order' => [['event_date', 'desc'], ['id', 'desc']],
                'columns' => [
                    ['key' => 'image', 'label' => 'Image', 'type' => 'image'],
                    ['key' => 'title', 'label' => 'Title', 'primary' => true],
                    ['key' => 'event_date', 'label' => 'Date', 'type' => 'date'],
                ],
                'fields' => [
                    ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'rules' => 'required|string|max:190', 'wide' => true],
                    ['key' => 'event_date', 'label' => 'Date', 'type' => 'date', 'rules' => 'required|date', 'default' => '@today'],
                    ['key' => 'image', 'label' => 'Image', 'type' => 'image', 'rules' => self::IMAGE],
                    ['key' => 'body', 'label' => 'Details', 'type' => 'html', 'rules' => 'nullable|string|max:100000', 'hint' => self::HTML_HINT],
                    ['key' => 'slug', 'label' => 'URL name (optional)', 'type' => 'text', 'rules' => 'nullable|string|max:150'],
                ],
            ],

            'web-people' => [
                ...self::base('Committees & people', 'person', 'Governing body, management committee, former head teachers / presidents, donors, student cabinet, scholar students...', WebPerson::class),
                'search' => ['name', 'designation', 'category'],
                'order' => [['group', 'asc'], ['position', 'asc'], ['id', 'asc']],
                'filters' => [['key' => 'group', 'label' => 'All lists', 'options' => $peopleGroups]],
                'columns' => [
                    ['key' => 'photo', 'label' => 'Photo', 'type' => 'image'],
                    ['key' => 'name', 'label' => 'Name', 'primary' => true],
                    ['key' => 'group', 'label' => 'List', 'type' => 'badge', 'options' => $peopleGroups],
                    ['key' => 'designation', 'label' => 'Designation'],
                    ['key' => 'position', 'label' => 'Order', 'type' => 'number'],
                ],
                'fields' => [
                    ['key' => 'group', 'label' => 'List', 'type' => 'select', 'rules' => 'required|in:'.implode(',', array_keys(WebPerson::GROUPS)), 'default' => 'governing', 'options' => $peopleGroups],
                    ['key' => 'name', 'label' => 'Name', 'type' => 'text', 'rules' => 'required|string|max:160'],
                    ['key' => 'category', 'label' => 'Category', 'type' => 'text', 'rules' => 'nullable|string|max:120', 'hint' => 'e.g. সভাপতি, শিক্ষক প্রতিনিধি. Scholar students: the exam (SSC, JSC).'],
                    ['key' => 'designation', 'label' => 'Designation', 'type' => 'text', 'rules' => 'nullable|string|max:160', 'hint' => 'Scholar students: the result (A+).'],
                    ['key' => 'photo', 'label' => 'Photo', 'type' => 'image', 'rules' => self::IMAGE],
                    ['key' => 'phone', 'label' => 'Phone', 'type' => 'text', 'rules' => 'nullable|string|max:40'],
                    ['key' => 'email', 'label' => 'Email', 'type' => 'text', 'rules' => 'nullable|email|max:160'],
                    ['key' => 'address', 'label' => 'Address', 'type' => 'text', 'rules' => 'nullable|string|max:255'],
                    ['key' => 'class_name', 'label' => 'Class (students)', 'type' => 'text', 'rules' => 'nullable|string|max:60'],
                    ['key' => 'roll', 'label' => 'Roll (students)', 'type' => 'text', 'rules' => 'nullable|string|max:30'],
                    ['key' => 'period', 'label' => 'Period / year', 'type' => 'text', 'rules' => 'nullable|string|max:80', 'hint' => 'e.g. 1995 - 2010'],
                    self::position(),
                    ['key' => 'note', 'label' => 'Description', 'type' => 'textarea', 'rules' => 'nullable|string|max:5000', 'wide' => true],
                ],
            ],

            'web-albums' => [
                ...self::base('Photo albums', 'album', 'Gallery albums. Add pictures under "Gallery photos".', WebAlbum::class),
                'search' => ['title'],
                'order' => [['position', 'asc'], ['id', 'desc']],
                'links' => [['label' => 'Gallery photos', 'href' => '/r/web-photos']],
                'columns' => [
                    ['key' => 'cover', 'label' => 'Cover', 'type' => 'image'],
                    ['key' => 'title', 'label' => 'Album', 'primary' => true],
                    ['key' => 'photos_count', 'label' => 'Photos', 'type' => 'number'],
                    ['key' => 'position', 'label' => 'Order', 'type' => 'number'],
                ],
                'computed' => fn (WebAlbum $a) => ['photos_count' => $a->photos()->count()],
                'fields' => [
                    ['key' => 'title', 'label' => 'Album name', 'type' => 'text', 'rules' => 'required|string|max:190', 'wide' => true],
                    ['key' => 'cover', 'label' => 'Cover picture', 'type' => 'image', 'rules' => self::IMAGE, 'hint' => 'The first photo is used when empty.'],
                    self::position(),
                ],
            ],

            'web-photos' => [
                ...self::base('Gallery photos', 'photo', 'Pictures inside the photo albums.', WebPhoto::class),
                'search' => ['caption'],
                'order' => [['web_album_id', 'desc'], ['position', 'asc'], ['id', 'asc']],
                'links' => [['label' => 'Albums', 'href' => '/r/web-albums']],
                'filters' => [['key' => 'web_album_id', 'label' => 'All albums', 'source' => 'web_albums']],
                'columns' => [
                    ['key' => 'image', 'label' => 'Photo', 'type' => 'image'],
                    ['key' => 'caption', 'label' => 'Caption', 'primary' => true],
                    ['key' => 'web_album_id', 'label' => 'Album', 'type' => 'lookup', 'source' => 'web_albums'],
                    ['key' => 'position', 'label' => 'Order', 'type' => 'number'],
                ],
                'fields' => [
                    ['key' => 'web_album_id', 'label' => 'Album', 'type' => 'select', 'source' => 'web_albums', 'rules' => 'required|exists:web_albums,id'],
                    ['key' => 'image', 'label' => 'Photo', 'type' => 'image', 'rules' => 'required|image|max:8192'],
                    ['key' => 'caption', 'label' => 'Caption', 'type' => 'text', 'rules' => 'nullable|string|max:200'],
                    self::position(),
                ],
            ],

            'web-videos' => [
                ...self::base('Video gallery', 'video', 'YouTube videos shown in the video gallery. Videos with the same album name are grouped together.', WebVideo::class),
                'search' => ['title', 'album'],
                'order' => [['album', 'asc'], ['position', 'asc'], ['id', 'desc']],
                'columns' => [
                    ['key' => 'title', 'label' => 'Title', 'primary' => true],
                    ['key' => 'album', 'label' => 'Album'],
                    ['key' => 'url', 'label' => 'YouTube link'],
                    ['key' => 'position', 'label' => 'Order', 'type' => 'number'],
                ],
                'fields' => [
                    ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'rules' => 'required|string|max:190', 'wide' => true],
                    ['key' => 'album', 'label' => 'Album', 'type' => 'text', 'rules' => 'nullable|string|max:190', 'hint' => 'e.g. সমুদ্র উপকূলবর্তী. Empty = "ভিডিও".'],
                    ['key' => 'url', 'label' => 'YouTube link', 'type' => 'url', 'rules' => 'required|url|max:500', 'wide' => true],
                    self::position(),
                ],
            ],

            'web-links' => [
                ...self::base('Links & tickers', 'link', 'Scrolling news, important links, students corner, service/login boxes and footer links.', WebLink::class),
                'search' => ['title', 'url'],
                'order' => [['group', 'asc'], ['position', 'asc'], ['id', 'asc']],
                'filters' => [['key' => 'group', 'label' => 'All groups', 'options' => $linkGroups]],
                'columns' => [
                    ['key' => 'image', 'label' => 'Icon', 'type' => 'image'],
                    ['key' => 'title', 'label' => 'Title', 'primary' => true],
                    ['key' => 'group', 'label' => 'Group', 'type' => 'badge', 'options' => $linkGroups],
                    ['key' => 'url', 'label' => 'Link'],
                    ['key' => 'is_active', 'label' => 'Visible', 'type' => 'bool'],
                ],
                'fields' => [
                    ['key' => 'group', 'label' => 'Group', 'type' => 'select', 'rules' => 'required|in:'.implode(',', array_keys(WebLink::GROUPS)), 'default' => 'important', 'options' => $linkGroups],
                    ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'rules' => 'required|string|max:5000'],
                    ['key' => 'url', 'label' => 'Link', 'type' => 'text', 'rules' => 'nullable|string|max:500', 'wide' => true],
                    ['key' => 'image', 'label' => 'Icon / logo', 'type' => 'image', 'rules' => self::IMAGE, 'hint' => 'Used by service boxes, login boxes, footer logos and social icons.'],
                    self::position(),
                    ['key' => 'is_active', 'label' => 'Visible', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => true],
                ],
                'check' => function (array $data) {
                    if (($data['group'] ?? '') !== 'ticker' && mb_strlen((string) ($data['title'] ?? '')) > 190) {
                        return ['title' => 'The title field must not be greater than 190 characters.'];
                    }

                    return [];
                },
            ],

            'web-downloads' => [
                ...self::base('Downloads', 'file', 'Forms, syllabuses, routines and other files people can download.', WebDownload::class),
                'search' => ['title', 'category'],
                'order' => [['published_on', 'desc'], ['id', 'desc']],
                'columns' => [
                    ['key' => 'title', 'label' => 'Title', 'primary' => true],
                    ['key' => 'category', 'label' => 'Category'],
                    ['key' => 'published_on', 'label' => 'Date', 'type' => 'date'],
                    ['key' => 'file', 'label' => 'File', 'type' => 'file'],
                ],
                'fields' => [
                    ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'rules' => 'required|string|max:190', 'wide' => true],
                    ['key' => 'category', 'label' => 'Category', 'type' => 'text', 'rules' => 'nullable|string|max:120'],
                    ['key' => 'published_on', 'label' => 'Date', 'type' => 'date', 'rules' => 'required|date', 'default' => '@today'],
                    ['key' => 'file', 'label' => 'File', 'type' => 'file', 'rules' => 'required|file|max:20480', 'wide' => true],
                ],
            ],

            'web-board-results' => [
                ...self::base('Board exam results', 'result', 'SSC / JSC / vocational public exam summaries shown on the home page.', WebBoardResult::class),
                'search' => ['exam', 'year'],
                'order' => [['exam', 'asc'], ['year', 'desc']],
                'columns' => [
                    ['key' => 'exam', 'label' => 'Exam', 'primary' => true],
                    ['key' => 'year', 'label' => 'Year'],
                    ['key' => 'examinees', 'label' => 'Examinees', 'type' => 'number'],
                    ['key' => 'passed', 'label' => 'Passed', 'type' => 'number'],
                    ['key' => 'a_plus', 'label' => 'A+', 'type' => 'number'],
                ],
                'fields' => [
                    ['key' => 'exam', 'label' => 'Exam', 'type' => 'text', 'rules' => 'required|string|max:40', 'hint' => 'e.g. এস.এস.সি, জে.এস.সি'],
                    ['key' => 'year', 'label' => 'Year', 'type' => 'number', 'rules' => 'required|integer|min:1950|max:2100', 'default' => (int) date('Y')],
                    ...collect(['examinees' => 'Examinees', 'passed' => 'Passed', 'a_plus' => 'A+', 'a' => 'A', 'a_minus' => 'A-', 'b' => 'B', 'c' => 'C', 'd' => 'D', 'f' => 'F'])
                        ->map(fn ($label, $key) => ['key' => $key, 'label' => $label, 'type' => 'number', 'rules' => 'required|integer|min:0|max:100000', 'default' => 0])
                        ->values()->all(),
                ],
            ],

            'web-contact-messages' => [
                ...self::base('Contact messages', 'message', 'Messages sent from the contact page of the website.', WebContactMessage::class),
                'search' => ['name', 'email', 'message'],
                'order' => [['is_read', 'asc'], ['id', 'desc']],
                'columns' => [
                    ['key' => 'name', 'label' => 'Name', 'primary' => true],
                    ['key' => 'email', 'label' => 'Email'],
                    ['key' => 'message', 'label' => 'Message'],
                    ['key' => 'created_at', 'label' => 'Received', 'type' => 'date'],
                    ['key' => 'is_read', 'label' => 'Read', 'type' => 'bool'],
                ],
                'fields' => [
                    ['key' => 'name', 'label' => 'Name', 'type' => 'text', 'rules' => 'required|string|max:120'],
                    ['key' => 'email', 'label' => 'Email', 'type' => 'text', 'rules' => 'required|email|max:160'],
                    ['key' => 'message', 'label' => 'Message', 'type' => 'textarea', 'rules' => 'required|string|max:5000', 'wide' => true],
                    ['key' => 'is_read', 'label' => 'Mark as read', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => true],
                ],
            ],

            't2-menus' => [
                ...self::base('Theme 2 menu', 'menu item', 'Top menu of Design 2 only. Design 1 keeps its own menu.', Theme2Menu::class),
                'search' => ['title', 'url'],
                'order' => [['parent_id', 'asc'], ['position', 'asc'], ['id', 'asc']],
                'columns' => [
                    ['key' => 'title', 'label' => 'Title', 'primary' => true],
                    ['key' => 'parent_id', 'label' => 'Parent', 'type' => 'lookup', 'source' => 't2_menu_parents', 'empty' => 'Top level'],
                    ['key' => 'url', 'label' => 'Link'],
                    ['key' => 'position', 'label' => 'Order', 'type' => 'number'],
                    ['key' => 'is_active', 'label' => 'Visible', 'type' => 'bool'],
                ],
                'fields' => [
                    ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'rules' => 'required|string|max:190'],
                    ['key' => 'parent_id', 'label' => 'Parent', 'type' => 'select', 'source' => 't2_menu_parents', 'blank' => 'Top level', 'rules' => 'nullable|integer'],
                    ['key' => 'url', 'label' => 'Link', 'type' => 'text', 'rules' => 'nullable|string|max:500', 'wide' => true, 'hint' => 'e.g. /teachers, /notice or https://...'],
                    self::position(),
                    ['key' => 'new_tab', 'label' => 'Open in a new tab', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => false],
                    ['key' => 'is_active', 'label' => 'Visible', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => true],
                ],
                'check' => function (array $data, $record) {
                    if ($record && ($data['parent_id'] ?? null) == $record->id) {
                        return ['parent_id' => 'An item cannot be its own parent.'];
                    }
                    if (! empty($data['parent_id']) && ! Theme2Menu::whereKey($data['parent_id'])->exists()) {
                        return ['parent_id' => 'Choose a Design 2 menu item.'];
                    }

                    return null;
                },
            ],

            't2-sliders' => [
                ...self::base('Theme 2 slider', 'slide', 'Pictures that rotate at the top of Design 2. Design 1 keeps its own slider.', Theme2Slider::class),
                'search' => ['title'],
                'order' => [['position', 'asc'], ['id', 'asc']],
                'columns' => [
                    ['key' => 'image', 'label' => 'Image', 'type' => 'image'],
                    ['key' => 'title', 'label' => 'Caption', 'primary' => true],
                    ['key' => 'position', 'label' => 'Order', 'type' => 'number'],
                    ['key' => 'is_active', 'label' => 'Visible', 'type' => 'bool'],
                ],
                'fields' => [
                    ['key' => 'image', 'label' => 'Image', 'type' => 'image', 'rules' => 'required|image|max:8192', 'wide' => true, 'hint' => 'Wide picture, about 960 × 220 px.'],
                    ['key' => 'title', 'label' => 'Caption', 'type' => 'text', 'rules' => 'nullable|string|max:190', 'wide' => true],
                    self::position(),
                    ['key' => 'is_active', 'label' => 'Visible', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => true],
                ],
            ],

            't2-messages' => [
                ...self::base('Theme 2 messages', 'message', 'The speech cards on the right of Design 2. Design 1 keeps its own messages.', Theme2Message::class),
                'search' => ['title', 'name', 'body'],
                'order' => [['position', 'asc'], ['id', 'asc']],
                'columns' => [
                    ['key' => 'image', 'label' => 'Photo', 'type' => 'image'],
                    ['key' => 'title', 'label' => 'Heading', 'primary' => true],
                    ['key' => 'name', 'label' => 'Name'],
                    ['key' => 'position', 'label' => 'Order', 'type' => 'number'],
                    ['key' => 'show_on_home', 'label' => 'Home page', 'type' => 'bool'],
                ],
                'fields' => [
                    ['key' => 'title', 'label' => 'Heading', 'type' => 'text', 'rules' => 'required|string|max:190', 'hint' => 'e.g. প্রিন্সিপালের বানী'],
                    ['key' => 'name', 'label' => 'Name', 'type' => 'text', 'rules' => 'nullable|string|max:120'],
                    ['key' => 'designation', 'label' => 'Designation', 'type' => 'text', 'rules' => 'nullable|string|max:160'],
                    ['key' => 'image', 'label' => 'Photo', 'type' => 'image', 'rules' => self::IMAGE],
                    ['key' => 'url', 'label' => 'Link (optional)', 'type' => 'text', 'rules' => 'nullable|string|max:500', 'hint' => 'Empty opens the message text on its own page.'],
                    ['key' => 'body', 'label' => 'Message', 'type' => 'html', 'rules' => 'nullable|string|max:100000', 'hint' => self::HTML_HINT],
                    self::position(),
                    ['key' => 'show_on_home', 'label' => 'Show on the home page', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => true, 'wide' => true],
                ],
            ],

            't2-important' => [
                ...self::base('Theme 2 important links', 'link', 'Links shown in the Design 2 important links box.', Theme2Link::class),
                'search' => ['title', 'url'],
                'order' => [['position', 'asc'], ['id', 'asc']],
                'defaults' => ['group' => 'important'],
                'filterQuery' => function ($query) {
                    $query->where('group', 'important');
                },
                'columns' => [
                    ['key' => 'title', 'label' => 'Title', 'primary' => true],
                    ['key' => 'url', 'label' => 'Link'],
                    ['key' => 'position', 'label' => 'Order', 'type' => 'number'],
                    ['key' => 'is_active', 'label' => 'Visible', 'type' => 'bool'],
                ],
                'fields' => [
                    ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'rules' => 'required|string|max:1000', 'wide' => true],
                    ['key' => 'url', 'label' => 'Link', 'type' => 'text', 'rules' => 'nullable|string|max:500', 'wide' => true],
                    self::position(),
                    ['key' => 'is_active', 'label' => 'Visible', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => true],
                ],
            ],

            't2-links' => [
                ...self::base('Theme 2 links', 'link', 'Scrolling news, important links and the eight home boxes of Design 2.', Theme2Link::class),
                'search' => ['title', 'url'],
                'order' => [['group', 'asc'], ['position', 'asc'], ['id', 'asc']],
                'filters' => [['key' => 'group', 'label' => 'All groups', 'options' => self::options(Theme2Link::GROUPS)]],
                'columns' => [
                    ['key' => 'title', 'label' => 'Title', 'primary' => true],
                    ['key' => 'group', 'label' => 'Group', 'type' => 'badge', 'options' => self::options(Theme2Link::GROUPS)],
                    ['key' => 'url', 'label' => 'Link'],
                    ['key' => 'position', 'label' => 'Order', 'type' => 'number'],
                    ['key' => 'is_active', 'label' => 'Visible', 'type' => 'bool'],
                ],
                'fields' => [
                    ['key' => 'group', 'label' => 'Group', 'type' => 'select', 'rules' => 'required|in:'.implode(',', array_keys(Theme2Link::GROUPS)), 'options' => self::options(Theme2Link::GROUPS)],
                    ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'rules' => 'required|string|max:1000', 'wide' => true],
                    ['key' => 'url', 'label' => 'Link', 'type' => 'text', 'rules' => 'nullable|string|max:500', 'wide' => true],
                    self::position(),
                    ['key' => 'is_active', 'label' => 'Visible', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => true],
                ],
            ],

            't2-gallery' => [
                ...self::base('Theme 2 gallery', 'photo', 'Photos on the Design 2 photo gallery page.', Theme2Photo::class),
                'search' => ['title'],
                'order' => [['position', 'asc'], ['id', 'asc']],
                'columns' => [
                    ['key' => 'image', 'label' => 'Photo', 'type' => 'image'],
                    ['key' => 'title', 'label' => 'Title', 'primary' => true],
                    ['key' => 'position', 'label' => 'Order', 'type' => 'number'],
                    ['key' => 'is_active', 'label' => 'Visible', 'type' => 'bool'],
                ],
                'fields' => [
                    ['key' => 'image', 'label' => 'Photo', 'type' => 'image', 'rules' => 'required|image|max:8192', 'wide' => true],
                    ['key' => 'title', 'label' => 'Photo title', 'type' => 'text', 'rules' => 'required|string|max:190', 'wide' => true],
                    self::position(),
                    ['key' => 'is_active', 'label' => 'Visible', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => true],
                ],
            ],

            't2-videos' => [
                ...self::base('Theme 2 videos', 'video', 'YouTube videos on the Design 2 home page and video gallery.', Theme2Video::class),
                'search' => ['title', 'url'],
                'order' => [['position', 'asc'], ['id', 'asc']],
                'columns' => [
                    ['key' => 'title', 'label' => 'Title', 'primary' => true],
                    ['key' => 'url', 'label' => 'YouTube link'],
                    ['key' => 'position', 'label' => 'Order', 'type' => 'number'],
                    ['key' => 'is_active', 'label' => 'Visible', 'type' => 'bool'],
                ],
                'fields' => [
                    ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'rules' => 'required|string|max:190', 'wide' => true],
                    ['key' => 'url', 'label' => 'YouTube link', 'type' => 'text', 'rules' => 'required|string|max:500', 'wide' => true, 'hint' => 'A youtube.com or youtu.be link.'],
                    self::position(),
                    ['key' => 'is_active', 'label' => 'Visible', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => true],
                ],
            ],

            't4-menus' => [
                ...self::base('Theme 4 menu', 'menu item', 'Top menu of Design 4 only.', Theme4Menu::class),
                'search' => ['title', 'url'],
                'order' => [['parent_id', 'asc'], ['position', 'asc'], ['id', 'asc']],
                'columns' => [
                    ['key' => 'title', 'label' => 'Title', 'primary' => true],
                    ['key' => 'parent_id', 'label' => 'Parent', 'type' => 'lookup', 'source' => 't4_menu_parents', 'empty' => 'Top level'],
                    ['key' => 'url', 'label' => 'Link'],
                    ['key' => 'position', 'label' => 'Order', 'type' => 'number'],
                    ['key' => 'is_active', 'label' => 'Visible', 'type' => 'bool'],
                ],
                'fields' => [
                    ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'rules' => 'required|string|max:190'],
                    ['key' => 'parent_id', 'label' => 'Parent', 'type' => 'select', 'source' => 't4_menu_parents', 'blank' => 'Top level', 'rules' => 'nullable|integer'],
                    ['key' => 'url', 'label' => 'Link', 'type' => 'text', 'rules' => 'nullable|string|max:500', 'wide' => true, 'hint' => 'e.g. /teachers, /notice or https://...'],
                    self::position(),
                    ['key' => 'new_tab', 'label' => 'Open in a new tab', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => false],
                    ['key' => 'is_active', 'label' => 'Visible', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => true],
                ],
                'check' => function (array $data, $record) {
                    if ($record && ($data['parent_id'] ?? null) == $record->id) {
                        return ['parent_id' => 'An item cannot be its own parent.'];
                    }
                    if (! empty($data['parent_id']) && ! Theme4Menu::whereKey($data['parent_id'])->exists()) {
                        return ['parent_id' => 'Choose a Design 4 menu item.'];
                    }

                    return null;
                },
            ],

            't4-sliders' => [
                ...self::base('Theme 4 slider', 'slide', 'Pictures that rotate at the top of Design 4.', Theme4Slider::class),
                'search' => ['title'],
                'order' => [['position', 'asc'], ['id', 'asc']],
                'columns' => [
                    ['key' => 'image', 'label' => 'Image', 'type' => 'image'],
                    ['key' => 'title', 'label' => 'Caption', 'primary' => true],
                    ['key' => 'position', 'label' => 'Order', 'type' => 'number'],
                    ['key' => 'is_active', 'label' => 'Visible', 'type' => 'bool'],
                ],
                'fields' => [
                    ['key' => 'image', 'label' => 'Image', 'type' => 'image', 'rules' => 'required|image|max:8192', 'wide' => true],
                    ['key' => 'title', 'label' => 'Caption', 'type' => 'text', 'rules' => 'nullable|string|max:190', 'wide' => true],
                    self::position(),
                    ['key' => 'is_active', 'label' => 'Visible', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => true],
                ],
            ],

            't4-messages' => [
                ...self::base('Theme 4 messages', 'message', 'Speech cards on Design 4 home.', Theme4Message::class),
                'search' => ['title', 'name', 'body'],
                'order' => [['position', 'asc'], ['id', 'asc']],
                'columns' => [
                    ['key' => 'image', 'label' => 'Photo', 'type' => 'image'],
                    ['key' => 'title', 'label' => 'Heading', 'primary' => true],
                    ['key' => 'name', 'label' => 'Name'],
                    ['key' => 'position', 'label' => 'Order', 'type' => 'number'],
                    ['key' => 'show_on_home', 'label' => 'Home page', 'type' => 'bool'],
                ],
                'fields' => [
                    ['key' => 'title', 'label' => 'Heading', 'type' => 'text', 'rules' => 'required|string|max:190', 'hint' => 'e.g. প্রিন্সিপালের বানী'],
                    ['key' => 'name', 'label' => 'Name', 'type' => 'text', 'rules' => 'nullable|string|max:120'],
                    ['key' => 'designation', 'label' => 'Designation', 'type' => 'text', 'rules' => 'nullable|string|max:160'],
                    ['key' => 'image', 'label' => 'Photo', 'type' => 'image', 'rules' => self::IMAGE],
                    ['key' => 'url', 'label' => 'Link (optional)', 'type' => 'text', 'rules' => 'nullable|string|max:500'],
                    ['key' => 'body', 'label' => 'Message', 'type' => 'html', 'rules' => 'nullable|string|max:100000', 'hint' => self::HTML_HINT],
                    self::position(),
                    ['key' => 'show_on_home', 'label' => 'Show on the home page', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => true, 'wide' => true],
                ],
            ],

            't4-important' => [
                ...self::base('Theme 4 important links', 'link', 'Links shown in the Design 4 important links box.', Theme4Link::class),
                'search' => ['title', 'url'],
                'order' => [['position', 'asc'], ['id', 'asc']],
                'defaults' => ['group' => 'important'],
                'filterQuery' => function ($query) {
                    $query->where('group', 'important');
                },
                'columns' => [
                    ['key' => 'title', 'label' => 'Title', 'primary' => true],
                    ['key' => 'url', 'label' => 'Link'],
                    ['key' => 'position', 'label' => 'Order', 'type' => 'number'],
                    ['key' => 'is_active', 'label' => 'Visible', 'type' => 'bool'],
                ],
                'fields' => [
                    ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'rules' => 'required|string|max:1000', 'wide' => true],
                    ['key' => 'url', 'label' => 'Link', 'type' => 'text', 'rules' => 'nullable|string|max:500', 'wide' => true],
                    self::position(),
                    ['key' => 'is_active', 'label' => 'Visible', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => true],
                ],
            ],

            't4-links' => [
                ...self::base('Theme 4 links', 'link', 'Scrolling news, boxes, sidebar and footer links of Design 4.', Theme4Link::class),
                'search' => ['title', 'url'],
                'order' => [['group', 'asc'], ['position', 'asc'], ['id', 'asc']],
                'filters' => [['key' => 'group', 'label' => 'All groups', 'options' => self::options(Theme4Link::GROUPS)]],
                'columns' => [
                    ['key' => 'title', 'label' => 'Title', 'primary' => true],
                    ['key' => 'group', 'label' => 'Group', 'type' => 'badge', 'options' => self::options(Theme4Link::GROUPS)],
                    ['key' => 'url', 'label' => 'Link'],
                    ['key' => 'position', 'label' => 'Order', 'type' => 'number'],
                    ['key' => 'is_active', 'label' => 'Visible', 'type' => 'bool'],
                ],
                'fields' => [
                    ['key' => 'group', 'label' => 'Group', 'type' => 'select', 'rules' => 'required|in:'.implode(',', array_keys(Theme4Link::GROUPS)), 'options' => self::options(Theme4Link::GROUPS)],
                    ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'rules' => 'required|string|max:1000', 'wide' => true],
                    ['key' => 'url', 'label' => 'Link', 'type' => 'text', 'rules' => 'nullable|string|max:500', 'wide' => true],
                    self::position(),
                    ['key' => 'is_active', 'label' => 'Visible', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => true],
                ],
            ],

            't4-gallery' => [
                ...self::base('Theme 4 gallery', 'photo', 'Photos on the Design 4 home gallery strip.', Theme4Photo::class),
                'search' => ['title'],
                'order' => [['position', 'asc'], ['id', 'asc']],
                'columns' => [
                    ['key' => 'image', 'label' => 'Photo', 'type' => 'image'],
                    ['key' => 'title', 'label' => 'Title', 'primary' => true],
                    ['key' => 'position', 'label' => 'Order', 'type' => 'number'],
                    ['key' => 'is_active', 'label' => 'Visible', 'type' => 'bool'],
                ],
                'fields' => [
                    ['key' => 'image', 'label' => 'Photo', 'type' => 'image', 'rules' => 'required|image|max:8192', 'wide' => true],
                    ['key' => 'title', 'label' => 'Photo title', 'type' => 'text', 'rules' => 'required|string|max:190', 'wide' => true],
                    self::position(),
                    ['key' => 'is_active', 'label' => 'Visible', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => true],
                ],
            ],

            't4-videos' => [
                ...self::base('Theme 4 videos', 'video', 'YouTube videos on the Design 4 home page.', Theme4Video::class),
                'search' => ['title', 'url'],
                'order' => [['position', 'asc'], ['id', 'asc']],
                'columns' => [
                    ['key' => 'title', 'label' => 'Title', 'primary' => true],
                    ['key' => 'url', 'label' => 'YouTube link'],
                    ['key' => 'position', 'label' => 'Order', 'type' => 'number'],
                    ['key' => 'is_active', 'label' => 'Visible', 'type' => 'bool'],
                ],
                'fields' => [
                    ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'rules' => 'required|string|max:190', 'wide' => true],
                    ['key' => 'url', 'label' => 'YouTube link', 'type' => 'text', 'rules' => 'required|string|max:500', 'wide' => true, 'hint' => 'A youtube.com or youtu.be link.'],
                    self::position(),
                    ['key' => 'is_active', 'label' => 'Visible', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => true],
                ],
            ],
        ];
    }
}
