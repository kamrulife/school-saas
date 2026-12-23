<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\LiveClass;
use App\Services\ZoomService;
use App\Support\Lookups;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class LiveClassController extends Controller
{
    public function __construct(private readonly ZoomService $zoom) {}

    public function index(Request $request): Response
    {
        $classId = (int) $request->query('class_id');

        $rows = LiveClass::query()
            ->with(['schoolClass:id,name', 'section:id,name', 'subject:id,name', 'creator:id,name'])
            ->when($classId, fn ($q) => $q->where('school_class_id', $classId))
            ->orderByDesc('date')
            ->orderByDesc('starts_at')
            ->limit(200)
            ->get()
            ->map(fn (LiveClass $c) => $this->serialize($c, host: true));

        return Inertia::render('Admin/LiveClass/Index', [
            'filters' => ['class_id' => $classId ?: ''],
            'classes' => $rows,
            'lookups' => Lookups::many(['classes', 'sections', 'subjects']),
            'zoom_configured' => $this->zoom->isConfigured(),
            'timezone' => $this->zoom->timezone(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'section_id' => ['nullable', Rule::exists('sections', 'id')->where('school_class_id', $request->input('school_class_id'))],
            'subject_id' => ['nullable', 'exists:subjects,id'],
            'date' => ['required', 'date'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'provider' => ['required', Rule::in(['zoom', 'manual'])],
            'join_url' => ['nullable', 'url', 'max:500', Rule::requiredIf($request->input('provider') === 'manual')],
            'meeting_password' => ['nullable', 'string', 'max:20'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $start = CarbonImmutable::parse($data['date'].' '.$data['starts_at'], $this->zoom->timezone());
        $end = CarbonImmutable::parse($data['date'].' '.$data['ends_at'], $this->zoom->timezone());
        $duration = max(1, (int) abs($start->diffInMinutes($end)));

        $meetingId = null;
        $joinUrl = trim((string) ($data['join_url'] ?? ''));
        $startUrl = null;
        $password = $data['meeting_password'] ?? null;

        if ($data['provider'] === 'zoom') {
            try {
                $meeting = $this->zoom->createMeeting([
                    'topic' => $data['title'],
                    'start_time' => $start->format('Y-m-d\TH:i:s'),
                    'duration' => $duration,
                    'password' => $password,
                    'agenda' => $data['remarks'] ?? null,
                ]);
            } catch (Throwable $e) {
                return back()->withErrors(['provider' => $e->getMessage()])->withInput();
            }

            if ($meeting['join_url'] === '') {
                return back()->withErrors(['provider' => 'Zoom did not return a join URL.'])->withInput();
            }

            $meetingId = $meeting['id'] ?: null;
            $joinUrl = $meeting['join_url'];
            $startUrl = $meeting['start_url'] ?: null;
            $password = $meeting['password'] ?: $password;
        }

        $row = LiveClass::create([
            'title' => $data['title'],
            'school_class_id' => $data['school_class_id'],
            'section_id' => $data['section_id'] ?? null,
            'subject_id' => $data['subject_id'] ?? null,
            'date' => $data['date'],
            'starts_at' => $data['starts_at'],
            'ends_at' => $data['ends_at'],
            'duration' => $duration,
            'provider' => $data['provider'],
            'meeting_id' => $meetingId,
            'meeting_password' => $password,
            'join_url' => $joinUrl,
            'start_url' => $startUrl,
            'remarks' => $data['remarks'] ?? null,
            'created_by' => $request->user()->id,
            'status' => 'scheduled',
        ]);

        Activity::record($request->user()->id, 'live_class.created', 'Created live class #'.$row->id.': '.$row->title);

        return back()->with('success', $data['provider'] === 'zoom'
            ? 'Zoom meeting created and live class saved.'
            : 'Live class saved with join link.');
    }

    public function destroy(Request $request, LiveClass $liveClass): RedirectResponse
    {
        if ($liveClass->provider === 'zoom' && $liveClass->meeting_id) {
            $this->zoom->deleteMeeting($liveClass->meeting_id);
        }

        $title = $liveClass->title;
        $id = $liveClass->id;
        $liveClass->delete();

        Activity::record($request->user()->id, 'live_class.deleted', "Deleted live class #{$id}: {$title}");

        return back()->with('success', 'Live class removed.');
    }

    /** @return array<string, mixed> */
    private function serialize(LiveClass $c, bool $host = false): array
    {
        return [
            'id' => $c->id,
            'title' => $c->title,
            'class_name' => $c->schoolClass?->name,
            'section_name' => $c->section?->name,
            'subject' => $c->subject?->name,
            'date' => $c->date?->toDateString(),
            'starts_at' => substr((string) $c->starts_at, 0, 5),
            'ends_at' => substr((string) $c->ends_at, 0, 5),
            'duration' => (int) $c->duration,
            'provider' => $c->provider,
            'meeting_id' => $c->meeting_id,
            'meeting_password' => $c->meeting_password,
            'join_url' => $c->join_url,
            'start_url' => $host ? $c->start_url : null,
            'remarks' => $c->remarks,
            'status' => $c->status,
            'host' => $c->creator?->name,
        ];
    }
}
