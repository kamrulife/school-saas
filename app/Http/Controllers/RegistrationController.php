<?php

namespace App\Http\Controllers;

use App\Models\AdmissionApplication;
use App\Models\Student;
use App\Support\Lookups;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RegistrationController extends Controller
{
    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));

        $pendingQuery = AdmissionApplication::with('schoolClass:id,name')
            ->where('status', 'pending')
            ->whereNotNull('completed_at');

        $awaitingPayment = AdmissionApplication::query()
            ->where('status', 'pending')
            ->whereNull('completed_at')
            ->count();

        $pending = (clone $pendingQuery)
            ->latest()
            ->limit(40)
            ->get()
            ->map(fn (AdmissionApplication $a) => [
                'id' => $a->id,
                'ref_no' => $a->ref_no,
                'name' => $a->name,
                'class_name' => $a->schoolClass?->name,
                'exam_roll' => $a->exam_roll,
                'father_phone' => $a->father_phone,
                'photo_url' => $a->photoUrl(),
                'list_status' => $a->list_status,
                'created_at' => $a->created_at?->toIso8601String(),
            ]);

        $students = Student::with(['schoolClass:id,name', 'section:id,name'])
            ->when($q !== '', function ($w) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $w->where(fn ($x) => $x->where('name', 'like', $like)
                    ->orWhere('student_uid', 'like', $like)
                    ->orWhere('father_phone', 'like', $like));
            })
            ->latest()
            ->limit(24)
            ->get()
            ->map(fn (Student $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'student_uid' => $s->student_uid,
                'class_name' => $s->schoolClass?->name,
                'section_name' => $s->section?->name,
                'roll_no' => $s->roll_no,
                'photo_url' => $s->photoUrl(),
                'status' => $s->status,
                'admitted_on' => $s->admitted_on?->toDateString(),
            ]);

        return Inertia::render('Admin/Registration/Index', [
            'pending' => $pending,
            'students' => $students,
            'filters' => ['q' => $q],
            'counts' => [
                'pending' => (clone $pendingQuery)->count(),
                'awaiting_payment' => $awaitingPayment,
                'registered' => Student::query()->where('status', 'active')->count(),
            ],
            'lookups' => Lookups::many(['classes']),
        ]);
    }
}
