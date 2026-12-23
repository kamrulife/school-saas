<?php

namespace App\Http\Controllers;

use App\Models\AcademicGroup;
use App\Models\AcademicSession;
use App\Models\Activity;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Shift;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Academic setup (administrators only): sessions, classes, sections, shifts and subjects.
 * One generic CRUD keyed by `{type}` keeps the five small lists together on one page.
 */
class AcademicsController extends Controller
{
    private const TYPES = [
        'session' => ['model' => AcademicSession::class, 'label' => 'Session'],
        'class' => ['model' => SchoolClass::class, 'label' => 'Class'],
        'section' => ['model' => Section::class, 'label' => 'Section'],
        'shift' => ['model' => Shift::class, 'label' => 'Shift'],
        'subject' => ['model' => Subject::class, 'label' => 'Subject'],
        'group' => ['model' => AcademicGroup::class, 'label' => 'Group'],
    ];

    public function index(): Response
    {
        $classes = SchoolClass::query()->orderBy('position')->orderBy('name')->get();
        $names = $classes->pluck('name', 'id');

        return Inertia::render('Admin/Academics/Index', [
            'sessions' => AcademicSession::query()->orderByDesc('name')->get(),
            'classes' => $classes->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'position' => $c->position,
                'students' => Student::where('school_class_id', $c->id)->count(),
            ]),
            'sections' => Section::query()->orderBy('school_class_id')->orderBy('name')->get()->map(fn ($s) => [
                'id' => $s->id,
                'name' => $s->name,
                'school_class_id' => $s->school_class_id,
                'class_name' => $names[$s->school_class_id] ?? '',
            ]),
            'shifts' => Shift::query()->orderBy('name')->get(),
            'subjects' => Subject::query()->orderBy('school_class_id')->orderBy('name')->get()->map(fn ($s) => [
                'id' => $s->id,
                'name' => $s->name,
                'code' => $s->code,
                'school_class_id' => $s->school_class_id,
                'class_name' => $s->school_class_id ? ($names[$s->school_class_id] ?? '') : 'All classes',
            ]),
            'groups' => AcademicGroup::query()->orderBy('position')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $config = $this->config($type);
        $data = $request->validate($this->rules($type));

        /** @var Model $record */
        $record = $config['model']::create($data);
        $this->afterSave($type, $record);

        Activity::record($request->user()->id, "academics.{$type}.created", "Added {$config['label']}: {$this->title($record)}");

        return back()->with('success', "{$config['label']} added.");
    }

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        $config = $this->config($type);
        $record = $config['model']::findOrFail($id);
        $data = $request->validate($this->rules($type, $record));

        $record->update($data);
        $this->afterSave($type, $record);

        Activity::record($request->user()->id, "academics.{$type}.updated", "Updated {$config['label']}: {$this->title($record)}");

        return back()->with('success', "{$config['label']} updated.");
    }

    public function destroy(Request $request, string $type, int $id): RedirectResponse
    {
        $config = $this->config($type);
        $record = $config['model']::findOrFail($id);
        $title = $this->title($record);

        try {
            $record->delete();
        } catch (QueryException) {
            // Foreign keys protect sessions/classes that students still belong to.
            return back()->with('error', "This {$config['label']} is in use and cannot be deleted.");
        }

        Activity::record($request->user()->id, "academics.{$type}.deleted", "Deleted {$config['label']}: {$title}");

        return back()->with('success', "{$config['label']} deleted.");
    }

    private function config(string $type): array
    {
        return self::TYPES[$type] ?? abort(404);
    }

    private function title(Model $record): string
    {
        return (string) $record->name;
    }

    /** Only one session may be the current one. */
    private function afterSave(string $type, Model $record): void
    {
        if ($type === 'session' && $record->is_current) {
            AcademicSession::where('id', '!=', $record->id)->update(['is_current' => false]);
        }
    }

    private function rules(string $type, ?Model $record = null): array
    {
        $id = $record?->id;

        return match ($type) {
            'session' => [
                'name' => ['required', 'string', 'max:50', Rule::unique('academic_sessions', 'name')->ignore($id)],
                'starts_on' => ['nullable', 'date'],
                'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
                'is_current' => ['boolean'],
            ],
            'class' => [
                'name' => ['required', 'string', 'max:50', Rule::unique('school_classes', 'name')->ignore($id)],
                'position' => ['required', 'integer', 'min:0', 'max:999'],
            ],
            'section' => [
                'school_class_id' => ['required', 'exists:school_classes,id'],
                'name' => ['required', 'string', 'max:50', Rule::unique('sections', 'name')
                    ->where('school_class_id', request('school_class_id'))->ignore($id)],
            ],
            'shift' => [
                'name' => ['required', 'string', 'max:50', Rule::unique('shifts', 'name')->ignore($id)],
            ],
            'subject' => [
                'name' => ['required', 'string', 'max:80', Rule::unique('subjects', 'name')
                    ->where('school_class_id', request('school_class_id'))->ignore($id)],
                'code' => ['nullable', 'string', 'max:20'],
                'school_class_id' => ['nullable', 'exists:school_classes,id'],
            ],
            'group' => [
                'name' => ['required', 'string', 'max:80', Rule::unique('academic_groups', 'name')->ignore($id)],
                'position' => ['required', 'integer', 'min:0', 'max:999'],
            ],
        };
    }
}
