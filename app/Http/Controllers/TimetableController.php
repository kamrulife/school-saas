<?php

namespace App\Http\Controllers;

use App\Models\Routine;
use App\Support\Lookups;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TimetableController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $classId = (int) $request->query('class_id');
        $sectionId = (int) $request->query('section_id');

        $periods = $classId
            ? Routine::with(['subject:id,name', 'employee:id,name', 'section:id,name'])
                ->where('school_class_id', $classId)
                ->when($sectionId, fn ($q) => $q->where(fn ($w) => $w->whereNull('section_id')->orWhere('section_id', $sectionId)))
                ->orderBy('day')->orderBy('starts_at')
                ->get()
                ->map(fn (Routine $r) => [
                    'id' => $r->id,
                    'day' => $r->day,
                    'starts_at' => substr((string) $r->starts_at, 0, 5),
                    'ends_at' => substr((string) $r->ends_at, 0, 5),
                    'subject' => $r->subject?->name,
                    'teacher' => $r->employee?->name,
                    'room' => $r->room,
                    'section' => $r->section?->name,
                    'meeting_url' => $r->meeting_url,
                ])
            : collect();

        return Inertia::render('Admin/Timetable/Index', [
            'filters' => ['class_id' => $classId ?: '', 'section_id' => $sectionId ?: ''],
            'periods' => $periods,
            'lookups' => Lookups::many(['classes', 'sections']),
        ]);
    }
}
