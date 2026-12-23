<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Question;
use App\Models\QuestionGroup;
use App\Models\QuestionPaper;
use App\Services\SiteSettings;
use App\Services\WebsiteSettings;
use App\Support\Lookups;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class QuestionPaperController extends Controller
{
    public function index(): Response
    {
        $papers = QuestionPaper::query()
            ->with(['exam:id,name', 'subject:id,name', 'schoolClass:id,name'])
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(fn (QuestionPaper $p) => [
                'id' => $p->id,
                'title' => $p->title,
                'exam' => $p->exam?->name,
                'subject' => $p->subject?->name,
                'class_name' => $p->schoolClass?->name,
                'full_marks' => $p->full_marks,
                'duration_minutes' => $p->duration_minutes,
                'question_count' => is_array($p->items) ? count($p->items) : 0,
                'is_published' => $p->is_published,
                'created_at' => $p->created_at?->format('d/m/Y'),
            ]);

        return Inertia::render('Admin/QuestionPapers/Index', [
            'papers' => $papers,
        ]);
    }

    public function create(Request $request): Response
    {
        $filters = [
            'class_id' => (string) $request->query('class_id', ''),
            'subject_id' => (string) $request->query('subject_id', ''),
            'group_id' => (string) $request->query('group_id', ''),
            'type' => (string) $request->query('type', ''),
            'level' => (string) $request->query('level', ''),
            'q' => trim((string) $request->query('q', '')),
        ];

        $bank = Question::query()
            ->with(['schoolClass:id,name', 'subject:id,name', 'group:id,name'])
            ->when($filters['class_id'] !== '', fn ($q) => $q->where('school_class_id', $filters['class_id']))
            ->when($filters['subject_id'] !== '', fn ($q) => $q->where('subject_id', $filters['subject_id']))
            ->when($filters['group_id'] !== '', fn ($q) => $q->where('question_group_id', $filters['group_id']))
            ->when($filters['type'] !== '', fn ($q) => $q->where('type', $filters['type']))
            ->when($filters['level'] !== '', fn ($q) => $q->where('level', $filters['level']))
            ->when($filters['q'] !== '', fn ($q) => $q->where('question', 'like', '%'.addcslashes($filters['q'], '%_\\').'%'))
            ->latest('id')
            ->limit(200)
            ->get()
            ->map(fn (Question $q) => $this->bankRow($q))
            ->values();

        return Inertia::render('Admin/QuestionPapers/Build', [
            'bank' => $bank,
            'filters' => $filters,
            'groups' => QuestionGroup::orderBy('name')->get(['id', 'name'])
                ->map(fn ($g) => ['id' => $g->id, 'label' => $g->name]),
            'lookups' => Lookups::many(['classes', 'subjects', 'exams']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'exam_id' => ['nullable', 'exists:exams,id'],
            'subject_id' => ['nullable', 'exists:subjects,id'],
            'school_class_id' => ['nullable', 'exists:school_classes,id'],
            'duration_minutes' => ['nullable', 'integer', 'min:5', 'max:600'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'is_published' => ['boolean'],
            'question_ids' => ['required', 'array', 'min:1', 'max:100'],
            'question_ids.*' => ['integer', 'exists:questions,id'],
        ]);

        $ordered = collect($data['question_ids'])->unique()->values();
        $questions = Question::query()->whereIn('id', $ordered)->get()->keyBy('id');
        $items = $ordered->map(function ($id) use ($questions) {
            $q = $questions->get($id);
            if (! $q) {
                return null;
            }

            return [
                'id' => $q->id,
                'type' => $q->type,
                'level' => $q->level,
                'question' => $q->question,
                'options' => array_values(array_filter([
                    $q->option_1,
                    $q->option_2,
                    $q->option_3,
                    $q->option_4,
                ], fn ($o) => $o !== null && $o !== '')),
                'answer' => $q->answer,
                'mark' => (float) $q->mark,
            ];
        })->filter()->values()->all();

        abort_if($items === [], 422);

        $fullMarks = (int) round(collect($items)->sum('mark'));

        $paper = QuestionPaper::create([
            'title' => $data['title'],
            'exam_id' => $data['exam_id'] ?? null,
            'subject_id' => $data['subject_id'] ?? null,
            'school_class_id' => $data['school_class_id'] ?? null,
            'body' => $data['instructions'] ?? null,
            'full_marks' => max(1, $fullMarks),
            'duration_minutes' => $data['duration_minutes'] ?? null,
            'items' => $items,
            'is_published' => $request->boolean('is_published'),
            'created_by' => $request->user()->id,
        ]);

        Activity::record($request->user()->id, 'question_paper.created', "Created question paper: {$paper->title}");

        return redirect()
            ->route('question-papers.print', $paper)
            ->with('success', 'Question paper created — you can print it.');
    }

    public function destroy(QuestionPaper $paper): RedirectResponse
    {
        $title = $paper->title;
        $paper->delete();
        Activity::record(request()->user()->id, 'question_paper.deleted', "Deleted question paper: {$title}");

        return back()->with('success', 'Question paper deleted.');
    }

    public function print(Request $request, QuestionPaper $paper): Response
    {
        $paper->load(['exam:id,name', 'subject:id,name', 'schoolClass:id,name']);
        $settings = app(SiteSettings::class);
        $web = app(WebsiteSettings::class);
        $withAnswers = $request->boolean('answers');

        $items = collect($paper->items ?? [])->map(function (array $item, int $i) use ($withAnswers) {
            return [
                'no' => $i + 1,
                'type' => $item['type'] ?? 'descriptive',
                'question' => (string) ($item['question'] ?? ''),
                'options' => array_values($item['options'] ?? []),
                'mark' => (float) ($item['mark'] ?? 1),
                'answer' => $withAnswers ? $this->formatAnswer($item) : null,
            ];
        })->values()->all();

        // Legacy papers with only free-text body
        if ($items === [] && filled($paper->body)) {
            $items = [[
                'no' => 1,
                'type' => 'descriptive',
                'question' => (string) $paper->body,
                'options' => [],
                'mark' => (float) $paper->full_marks,
                'answer' => null,
            ]];
        }

        return Inertia::render('Print/QuestionPaper', [
            'paper' => [
                'id' => $paper->id,
                'title' => $paper->title,
                'exam' => $paper->exam?->name,
                'subject' => $paper->subject?->name,
                'class_name' => $paper->schoolClass?->name,
                'full_marks' => $paper->full_marks,
                'duration_minutes' => $paper->duration_minutes,
                'instructions' => $paper->body,
                'with_answers' => $withAnswers,
                'items' => $items,
            ],
            'school' => [
                'name' => $web->schoolName() ?: ($settings->get('site_name') ?: config('app.name')),
                'logo' => $settings->url($settings->get('favicon')) ?: $settings->url($settings->get('header_logo')),
                'address' => trim(preg_replace('/\s+/u', ' ', str_replace(["\r\n", "\n", "\r"], ', ', (string) $web->get('web_address')))),
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function bankRow(Question $q): array
    {
        return [
            'id' => $q->id,
            'type' => $q->type,
            'level' => $q->level,
            'class_name' => $q->schoolClass?->name,
            'subject_name' => $q->subject?->name,
            'group_name' => $q->group?->name,
            'question' => $q->question,
            'options' => array_values(array_filter([$q->option_1, $q->option_2, $q->option_3, $q->option_4])),
            'mark' => (float) $q->mark,
        ];
    }

    /** @param  array<string, mixed>  $item */
    private function formatAnswer(array $item): ?string
    {
        $type = (string) ($item['type'] ?? '');
        $answer = $item['answer'] ?? null;
        $options = array_values($item['options'] ?? []);
        $letters = ['A', 'B', 'C', 'D'];

        if (in_array($type, ['single', 'multi'], true)) {
            $nums = array_values(array_filter(array_map('intval', explode(',', (string) $answer))));

            return collect($nums)
                ->map(function (int $n) use ($letters, $options) {
                    $label = $letters[$n - 1] ?? (string) $n;
                    $text = $options[$n - 1] ?? '';

                    return $text !== '' ? "{$label}) {$text}" : $label;
                })
                ->implode(', ') ?: null;
        }

        if ($type === 'true_false') {
            return $answer === 'true' ? 'True' : 'False';
        }

        $text = trim((string) $answer);

        return $text !== '' ? $text : null;
    }
}
