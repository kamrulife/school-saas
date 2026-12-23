<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Support\Lookups;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CardController extends Controller
{
    public function index(Request $request): Response
    {
        $classId = (int) $request->query('class_id');

        $students = Student::with(['schoolClass:id,name', 'section:id,name'])
            ->where('status', 'active')
            ->when($classId, fn ($q) => $q->where('school_class_id', $classId))
            ->orderBy('school_class_id')->orderBy('roll_no')
            ->limit(300)
            ->get();

        return Inertia::render('Admin/Cards/Index', [
            'rows' => $students->map(fn (Student $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'student_uid' => $s->student_uid,
                'roll_no' => $s->roll_no,
                'class_name' => $s->schoolClass?->name,
                'section_name' => $s->section?->name,
                'card_expires_on' => $s->card_expires_on?->toDateString(),
            ])->values(),
            'lookups' => Lookups::many(['classes']),
            'filters' => ['class_id' => $classId ?: ''],
        ]);
    }

    public function validity(): Response
    {
        return Inertia::render('Admin/Cards/Validity', [
            'lookups' => Lookups::many(['classes', 'sections']),
        ]);
    }

    public function updateValidity(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'section_id' => ['nullable', 'exists:sections,id'],
            'card_expires_on' => ['required', 'date'],
        ]);

        $count = Student::query()
            ->where('school_class_id', $data['school_class_id'])
            ->when($data['section_id'] ?? null, fn ($q, $id) => $q->where('section_id', $id))
            ->update(['card_expires_on' => $data['card_expires_on']]);

        return back()->with('success', "{$count} card(s) updated.");
    }
}
