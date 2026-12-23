<?php

namespace App\Http\Controllers;

use App\Models\Homework;
use App\Models\Notice;
use App\Models\TeacherSubject;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class TeacherDeskController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();

        $assignmentsQuery = TeacherSubject::query()
            ->with(['subject:id,name', 'schoolClass:id,name', 'employee:id,name'])
            ->when(
                ! $isAdmin,
                fn ($q) => $q->where(fn ($inner) => $inner
                    ->where('user_id', $user->id)
                    ->orWhereHas('employee', fn ($e) => $e->where('user_id', $user->id))),
            )
            ->orderBy('school_class_id')
            ->orderBy('subject_id');

        $assignments = $assignmentsQuery->limit($isAdmin ? 24 : 40)->get();

        $homeworkQuery = Homework::query()
            ->with(['schoolClass:id,name', 'subject:id,name'])
            ->when(! $isAdmin, fn ($q) => $q->where('created_by', $user->id))
            ->latest('due_on')
            ->limit(8);

        $notices = Notice::query()
            ->whereIn('audience', ['all', 'staff'])
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_on')
            ->limit(6)
            ->get(['id', 'title', 'body', 'published_on', 'is_pinned']);

        $myAssignmentCount = $isAdmin
            ? TeacherSubject::query()->count()
            : TeacherSubject::query()
                ->where(fn ($q) => $q
                    ->where('user_id', $user->id)
                    ->orWhereHas('employee', fn ($e) => $e->where('user_id', $user->id)))
                ->count();

        $homeworkCount = $isAdmin
            ? Homework::query()->count()
            : Homework::query()->where('created_by', $user->id)->count();

        $classCount = $assignments->pluck('school_class_id')->filter()->unique()->count();

        return Inertia::render('Teacher/Home', [
            'role' => $user->role,
            'isAdmin' => $isAdmin,
            'stats' => [
                ['key' => 'exams', 'label' => $isAdmin ? 'Subject links' : 'My subjects', 'value' => $myAssignmentCount, 'format' => 'number'],
                ['key' => 'students', 'label' => $isAdmin ? 'Classes covered' : 'My classes', 'value' => $classCount, 'format' => 'number'],
                ['key' => 'entries', 'label' => $isAdmin ? 'Homework (all)' : 'My homework', 'value' => $homeworkCount, 'format' => 'number'],
                ['key' => 'notices', 'label' => 'Staff notices', 'value' => $notices->count(), 'format' => 'number'],
            ],
            'assignments' => $assignments->map(fn (TeacherSubject $a) => [
                'id' => $a->id,
                'subject' => $a->subject?->name,
                'class_name' => $a->schoolClass?->name ?? 'All classes',
                'teacher' => $a->employee?->name,
            ])->values(),
            'homework' => $homeworkQuery->get()->map(fn (Homework $h) => [
                'id' => $h->id,
                'title' => $h->title,
                'class_name' => $h->schoolClass?->name,
                'subject' => $h->subject?->name,
                'due_on' => $h->due_on?->toDateString(),
            ])->values(),
            'notices' => $notices->map(fn (Notice $n) => [
                'id' => $n->id,
                'title' => $n->title,
                'excerpt' => Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags((string) $n->body)) ?? ''), 140),
                'published_on' => $n->published_on?->toDateString(),
                'is_pinned' => (bool) $n->is_pinned,
            ])->values(),
            'tools' => [
                ['name' => 'Attendance', 'href' => '/attendance', 'hint' => 'Mark class attendance'],
                ['name' => 'Enter marks', 'href' => '/marks', 'hint' => 'Exam mark entry'],
                ['name' => 'Homework', 'href' => '/r/homework', 'hint' => 'Assign & track work'],
                ['name' => 'Timetable', 'href' => '/r/class-routines', 'hint' => 'Class routines'],
                ['name' => 'Question papers', 'href' => '/question-papers', 'hint' => 'Build papers'],
                ['name' => 'Notices', 'href' => '/r/notices', 'hint' => 'Staff & school notes'],
                ...($isAdmin ? [
                    ['name' => 'Assign teachers', 'href' => '/r/teacher-subjects', 'hint' => 'Link class · subject · teacher'],
                    ['name' => 'Employees', 'href' => '/r/employees', 'hint' => 'Teacher staff records'],
                ] : []),
            ],
        ]);
    }
}
