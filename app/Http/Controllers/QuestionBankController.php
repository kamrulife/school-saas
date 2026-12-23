<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Question;
use App\Models\QuestionGroup;
use App\Services\QuestionImporter;
use App\Support\Lookups;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QuestionBankController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $this->filters($request);
        $page = $this->query($filters)
            ->with(['schoolClass:id,name', 'section:id,name', 'subject:id,name', 'group:id,name'])
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('Admin/QuestionBank/Index', [
            'questions' => $page->getCollection()->map(fn (Question $q) => $this->row($q))->values(),
            'pagination' => [
                'current' => $page->currentPage(),
                'last' => $page->lastPage(),
                'total' => $page->total(),
                'prev' => $page->previousPageUrl(),
                'next' => $page->nextPageUrl(),
            ],
            'filters' => $filters,
            'stats' => [
                'total' => Question::count(),
                'by_type' => Question::query()->selectRaw('type, count(*) as n')->groupBy('type')->pluck('n', 'type'),
            ],
            'groups' => QuestionGroup::withCount('questions')->orderBy('name')->get(['id', 'name'])
                ->map(fn ($g) => ['id' => $g->id, 'label' => $g->name, 'count' => $g->questions_count]),
            'lookups' => Lookups::many(['classes', 'sections', 'subjects']),
            'bdBankSize' => $this->bdBankSize(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Question::create([...$this->validated($request), 'created_by' => $request->user()->id]);

        return back()->with('success', 'Question added.');
    }

    public function update(Request $request, Question $question): RedirectResponse
    {
        $question->update($this->validated($request));

        return back()->with('success', 'Question updated.');
    }

    public function destroy(Question $question): RedirectResponse
    {
        $question->delete();

        return back()->with('success', 'Question deleted.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = $request->validate(['ids' => ['required', 'array', 'min:1'], 'ids.*' => ['integer']])['ids'];
        $count = Question::whereIn('id', $ids)->delete();

        return back()->with('success', "{$count} question(s) deleted.");
    }

    public function importBangladesh(Request $request, QuestionImporter $importer): RedirectResponse
    {
        $result = $importer->importBangladeshBank($request->user()->id);

        Activity::record($request->user()->id, 'questions.imported', "Imported {$result['imported']} questions from the Bangladesh question bank");

        return back()->with('success', "{$result['imported']} Bangladeshi question(s) imported".($result['skipped'] ? ", {$result['skipped']} already existed or had no matching class." : '.'));
    }

    public function importCsv(Request $request, QuestionImporter $importer): RedirectResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
            'school_class_id' => ['nullable', 'exists:school_classes,id'],
            'section_id' => ['nullable', 'exists:sections,id'],
            'subject_id' => ['nullable', 'exists:subjects,id'],
        ]);

        $result = $importer->importCsv($request->file('file')->getRealPath(), $data, $request->user()->id);

        Activity::record($request->user()->id, 'questions.imported', "Imported {$result['imported']} questions from CSV");

        $message = "{$result['imported']} question(s) imported, {$result['skipped']} skipped.";

        return $result['errors'] && ! $result['imported']
            ? back()->with('error', $message.' '.implode(' ', array_slice($result['errors'], 0, 3)))
            : back()->with('success', $message);
    }

    public function sample(): StreamedResponse
    {
        return response()->streamDownload(function () {
            echo "\xEF\xBB\xBF".QuestionImporter::sampleCsv();
        }, 'import_question_sample.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function export(Request $request): StreamedResponse
    {
        $questions = $this->query($this->filters($request))->with('group:id,name')->orderBy('id')->get();

        return response()->streamDownload(function () use ($questions) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['question type', 'question group', 'question level', 'question', 'mark', 'option_1', 'option_2', 'option_3', 'option_4', 'answer']);
            $types = ['single' => 'single_choice', 'multi' => 'multi_choice', 'true_false' => 'true_false', 'descriptive' => 'descriptive'];
            foreach ($questions as $q) {
                $answer = match ($q->type) {
                    'single' => 'option_'.$q->answer,
                    'multi' => json_encode(array_map(fn ($n) => "option_{$n}", $q->correctOptions())),
                    'true_false' => strtoupper((string) $q->answer),
                    default => $q->answer,
                };
                fputcsv($out, [$types[$q->type], $q->group?->name, $q->level, $q->question, $q->mark, $q->option_1, $q->option_2, $q->option_3, $q->option_4, $answer]);
            }
            fclose($out);
        }, 'question_bank.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function storeGroup(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120', 'unique:question_groups,name']]);
        QuestionGroup::create($data);

        return back()->with('success', 'Question group added.');
    }

    public function destroyGroup(QuestionGroup $group): RedirectResponse
    {
        $group->delete();

        return back()->with('success', 'Question group deleted. Its questions were kept.');
    }

    private function validated(Request $request): array
    {
        $type = $request->input('type');
        $choice = in_array($type, ['single', 'multi'], true);

        $data = $request->validate([
            'type' => ['required', Rule::in(Question::TYPES)],
            'level' => ['required', Rule::in(Question::LEVELS)],
            'school_class_id' => ['nullable', 'exists:school_classes,id'],
            'section_id' => ['nullable', 'exists:sections,id'],
            'subject_id' => ['nullable', 'exists:subjects,id'],
            'question_group_id' => ['nullable', 'exists:question_groups,id'],
            'question' => ['required', 'string', 'max:5000'],
            'option_1' => [Rule::requiredIf($choice), 'nullable', 'string', 'max:1000'],
            'option_2' => [Rule::requiredIf($choice), 'nullable', 'string', 'max:1000'],
            'option_3' => [Rule::requiredIf($type === 'multi'), 'nullable', 'string', 'max:1000'],
            'option_4' => [Rule::requiredIf($type === 'multi'), 'nullable', 'string', 'max:1000'],
            'answer' => [Rule::requiredIf($type !== 'descriptive'), 'nullable'],
            'mark' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $data['answer'] = match ($type) {
            'single' => (string) (int) (is_array($data['answer']) ? ($data['answer'][0] ?? 0) : $data['answer']),
            'multi' => collect((array) $data['answer'])->map(fn ($n) => (int) $n)->filter()->unique()->sort()->implode(','),
            'true_false' => in_array($data['answer'], [true, 'true', '1', 1], true) ? 'true' : 'false',
            default => is_string($data['answer'] ?? null) ? $data['answer'] : null,
        };

        if ($choice && in_array($data['answer'], ['', '0'], true)) {
            throw ValidationException::withMessages(['answer' => 'Pick the correct answer.']);
        }

        if (! $choice) {
            $data = [...$data, 'option_1' => null, 'option_2' => null, 'option_3' => null, 'option_4' => null];
        }

        return $data;
    }

    private function filters(Request $request): array
    {
        return [
            'q' => trim((string) $request->query('q', '')),
            'class_id' => (string) $request->query('class_id', ''),
            'subject_id' => (string) $request->query('subject_id', ''),
            'group_id' => (string) $request->query('group_id', ''),
            'type' => (string) $request->query('type', ''),
            'level' => (string) $request->query('level', ''),
        ];
    }

    private function query(array $f): Builder
    {
        return Question::query()
            ->when($f['class_id'] !== '', fn ($q) => $q->where('school_class_id', $f['class_id']))
            ->when($f['subject_id'] !== '', fn ($q) => $q->where('subject_id', $f['subject_id']))
            ->when($f['group_id'] !== '', fn ($q) => $q->where('question_group_id', $f['group_id']))
            ->when($f['type'] !== '', fn ($q) => $q->where('type', $f['type']))
            ->when($f['level'] !== '', fn ($q) => $q->where('level', $f['level']))
            ->when($f['q'] !== '', fn ($q) => $q->where('question', 'like', '%'.addcslashes($f['q'], '%_\\').'%'));
    }

    private function row(Question $q): array
    {
        return [
            'id' => $q->id,
            'type' => $q->type,
            'level' => $q->level,
            'school_class_id' => $q->school_class_id,
            'section_id' => $q->section_id,
            'subject_id' => $q->subject_id,
            'question_group_id' => $q->question_group_id,
            'class_name' => $q->schoolClass?->name,
            'section_name' => $q->section?->name,
            'subject_name' => $q->subject?->name,
            'group_name' => $q->group?->name,
            'question' => $q->question,
            'options' => [$q->option_1, $q->option_2, $q->option_3, $q->option_4],
            'answer' => $q->answer,
            'correct' => $q->correctOptions(),
            'mark' => $q->mark,
        ];
    }

    private function bdBankSize(): int
    {
        $total = 0;

        foreach (QuestionImporter::BANK_FILES as $file) {
            $blocks = json_decode((string) @file_get_contents(database_path($file)), true) ?: [];
            $total += (int) collect($blocks)->sum(fn ($b) => count($b['items'] ?? []) * max(1, count($b['classes'] ?? [1])));
        }

        return $total;
    }
}
