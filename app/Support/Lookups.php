<?php

namespace App\Support;

use App\Models\AcademicGroup;
use App\Models\AcademicSession;
use App\Models\Book;
use App\Models\Employee;
use App\Models\Exam;
use App\Models\FeeHead;
use App\Models\Hostel;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Shift;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TransportRoute;
use App\Models\User;
use App\Models\Theme2Menu;
use App\Models\Theme4Menu;
use App\Models\WebAlbum;
use App\Models\WebMenu;

/**
 * Small id/label lists used by dropdowns across the school screens.
 * Each item: ['id' => int, 'label' => string, 'parent' => ?int (class id for sections/subjects), ...extras].
 */
class Lookups
{
    /** @return list<array<string, mixed>> */
    public static function get(string $source): array
    {
        return match ($source) {
            'classes' => SchoolClass::orderBy('position')->orderBy('name')->get(['id', 'name'])
                ->map(fn ($c) => ['id' => $c->id, 'label' => $c->name])->all(),
            'sections' => Section::with('schoolClass:id,name')->orderBy('school_class_id')->orderBy('name')->get()
                ->map(fn ($s) => ['id' => $s->id, 'label' => ($s->schoolClass?->name ?? '').' - '.$s->name, 'short' => $s->name, 'parent' => $s->school_class_id])->all(),
            'subjects' => Subject::orderBy('name')->get(['id', 'name', 'school_class_id'])
                ->map(fn ($s) => ['id' => $s->id, 'label' => $s->name, 'parent' => $s->school_class_id])->all(),
            'sessions' => AcademicSession::orderByDesc('name')->get(['id', 'name', 'is_current'])
                ->map(fn ($s) => ['id' => $s->id, 'label' => $s->name, 'current' => (bool) $s->is_current])->all(),
            'shifts' => Shift::orderBy('name')->get(['id', 'name'])->map(fn ($s) => ['id' => $s->id, 'label' => $s->name])->all(),
            'students' => Student::with(['schoolClass:id,name', 'section:id,name'])->where('status', 'active')
                ->orderBy('school_class_id')->orderBy('section_id')->orderBy('roll_no')->limit(3000)->get()
                ->map(fn ($s) => [
                    'id' => $s->id,
                    'label' => "{$s->student_uid} · {$s->name}".($s->schoolClass ? " ({$s->schoolClass->name}".($s->section ? "-{$s->section->name}" : '').')' : ''),
                    'roll_no' => $s->roll_no === null ? '' : (string) $s->roll_no,
                    'student_uid' => (string) ($s->student_uid ?? ''),
                    'class_id' => $s->school_class_id,
                    'section_id' => $s->section_id,
                    'session_id' => $s->academic_session_id,
                ])->all(),
            'employees' => Employee::orderBy('name')->get(['id', 'name', 'designation'])
                ->map(fn ($e) => ['id' => $e->id, 'label' => "{$e->name} ({$e->designation})"])->all(),
            'exams' => Exam::orderByDesc('id')->get()
                ->map(function ($e) {
                    $kind = (string) ($e->exam_kind ?? 'school');

                    return [
                        'id' => $e->id,
                        'label' => $e->name,
                        'parent' => $e->school_class_id,
                        'session_id' => $e->academic_session_id,
                        'kind' => in_array($kind, ['school', 'board'], true) ? $kind : 'school',
                    ];
                })->all(),
            'books' => Book::orderBy('title')->get(['id', 'title', 'author'])
                ->map(fn ($b) => ['id' => $b->id, 'label' => $b->title.($b->author ? " — {$b->author}" : '')])->all(),
            'routes' => TransportRoute::orderBy('name')->get(['id', 'name', 'vehicle_no'])
                ->map(fn ($r) => ['id' => $r->id, 'label' => $r->name.($r->vehicle_no ? " ({$r->vehicle_no})" : '')])->all(),
            'hostels' => Hostel::orderBy('name')->get(['id', 'name'])->map(fn ($h) => ['id' => $h->id, 'label' => $h->name])->all(),
            'fee_heads' => FeeHead::orderBy('name')->get(['id', 'name', 'amount'])
                ->map(fn ($f) => ['id' => $f->id, 'label' => $f->name, 'amount' => (float) $f->amount])->all(),
            'groups' => AcademicGroup::orderBy('position')->orderBy('name')->get(['id', 'name'])
                ->map(fn ($g) => ['id' => $g->id, 'label' => $g->name])->all(),
            'teachers' => User::query()->whereIn('role', [User::ROLE_TEACHER, User::ROLE_ADMIN])->orderBy('name')->get(['id', 'name'])
                ->map(fn ($u) => ['id' => $u->id, 'label' => $u->name])->all(),
            // Active teacher employees (panel login is created automatically when assigned).
            'class_teachers' => Employee::query()
                ->where('status', 'active')
                ->where('web_group', 'teacher')
                ->orderBy('name')
                ->get(['id', 'name', 'designation', 'user_id'])
                ->map(fn ($e) => [
                    'id' => $e->id,
                    'label' => $e->name.($e->designation ? " ({$e->designation})" : ''),
                ])->all(),
            // Items that can hold a submenu: top-level and second-level entries.
            'web_menu_parents' => WebMenu::with('parent:id,title')->where(fn ($q) => $q->whereNull('parent_id')
                ->orWhereIn('parent_id', WebMenu::whereNull('parent_id')->select('id')))
                ->orderByRaw('parent_id is not null')->orderBy('position')->get(['id', 'title', 'parent_id'])
                ->map(fn ($m) => ['id' => $m->id, 'label' => ($m->parent ? $m->parent->title.' › ' : '').$m->title])->all(),
            't2_menu_parents' => Theme2Menu::with('parent:id,title')->where(fn ($q) => $q->whereNull('parent_id')
                ->orWhereIn('parent_id', Theme2Menu::whereNull('parent_id')->select('id')))
                ->orderByRaw('parent_id is not null')->orderBy('position')->get(['id', 'title', 'parent_id'])
                ->map(fn ($m) => ['id' => $m->id, 'label' => ($m->parent ? $m->parent->title.' › ' : '').$m->title])->all(),
            't4_menu_parents' => Theme4Menu::with('parent:id,title')->where(fn ($q) => $q->whereNull('parent_id')
                ->orWhereIn('parent_id', Theme4Menu::whereNull('parent_id')->select('id')))
                ->orderByRaw('parent_id is not null')->orderBy('position')->get(['id', 'title', 'parent_id'])
                ->map(fn ($m) => ['id' => $m->id, 'label' => ($m->parent ? $m->parent->title.' › ' : '').$m->title])->all(),
            'web_albums' => WebAlbum::orderBy('position')->orderByDesc('id')->get(['id', 'title'])
                ->map(fn ($a) => ['id' => $a->id, 'label' => $a->title])->all(),
            default => [],
        };
    }

    /** @param  list<string>  $sources */
    public static function many(array $sources): array
    {
        return collect($sources)->unique()->mapWithKeys(fn ($s) => [$s => self::get($s)])->all();
    }

    /** The standard class / section / session lists most pages need. */
    public static function academic(): array
    {
        return self::many(['sessions', 'classes', 'sections', 'subjects']);
    }
}
