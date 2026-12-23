<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Exam;
use App\Models\OnlineExam;
use App\Models\Question;
use App\Services\OnlineExamGrader;
use App\Support\Lookups;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class OnlineExamController extends Controller
{
    public function __construct(private readonly OnlineExamGrader $grader) {}

    public function index(): Response
    {
        $exams = OnlineExam::query()
            ->with(['exam:id,name', 'subject:id,name', 'schoolClass:id,name', 'section:id,name'])
            ->withCount(['questions', 'attempts'])
            ->withSum('questions as total_marks', 'mark')
            ->latest()
            ->get();

        return Inertia::render('Admin/OnlineExams/Index', [
            'exams' => $exams->map(fn (OnlineExam $exam) => [
                'id' => $exam->id,
                'title' => $exam->title,
                'exam' => $exam->exam?->name,
                'subject' => $exam->subject?->name,
                'class_name' => $exam->schoolClass?->name,
                'section_name' => $exam->section?->name,
                'starts_at' => $exam->starts_at?->format('d M Y, h:i A'),
                'ends_at' => $exam->ends_at?->format('d M Y, h:i A'),
                'duration_minutes' => $exam->duration_minutes,
                'questions_count' => $exam->questions_count,
                'attempts_count' => $exam->attempts_count,
                'is_published' => $exam->is_published,
                'total_marks' => (float) $exam->total_marks,
            ]),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Admin/OnlineExams/Form', $this->formProps($request));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $paper = Exam::findOrFail($data['exam_id']);
        $this->assertClassMatches($paper, (int) $data['school_class_id']);
        $this->assertHasMcqs($data['question_ids']);

        $online = DB::transaction(function () use ($data, $paper, $request) {
            $online = OnlineExam::create([
                'exam_id' => $paper->id,
                'subject_id' => $data['subject_id'],
                'school_class_id' => $data['school_class_id'],
                'section_id' => $data['section_id'] ?: null,
                'academic_session_id' => $paper->academic_session_id,
                'title' => $data['title'],
                'instructions' => $data['instructions'] ?: null,
                'duration_minutes' => $data['duration_minutes'],
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
                'is_published' => (bool) ($data['is_published'] ?? false),
                'shuffle' => (bool) ($data['shuffle'] ?? true),
                'created_by' => $request->user()->id,
            ]);
            $this->grader->syncQuestions($online, $data['question_ids']);

            return $online;
        });

        Activity::record($request->user()->id, 'online_exam.created', "Created online exam {$online->title}");

        return redirect()->route('online-exams.show', $online)->with('success', 'Online MCQ exam created. Student scores are saved on the marksheet.');
    }

    public function show(OnlineExam $onlineExam): Response
    {
        $onlineExam->load(['exam:id,name,full_marks,pass_marks,is_published', 'subject:id,name', 'schoolClass:id,name', 'section:id,name', 'questions']);
        $attempts = $onlineExam->attempts()->with('student:id,name,roll_no,student_uid')->latest('submitted_at')->get();

        return Inertia::render('Admin/OnlineExams/Show', [
            'exam' => [
                'id' => $onlineExam->id,
                'title' => $onlineExam->title,
                'paper' => $onlineExam->exam?->name,
                'paper_id' => $onlineExam->exam_id,
                'subject' => $onlineExam->subject?->name,
                'class_name' => $onlineExam->schoolClass?->name,
                'section_name' => $onlineExam->section?->name,
                'starts_at' => $onlineExam->starts_at?->format('d M Y, h:i A'),
                'ends_at' => $onlineExam->ends_at?->format('d M Y, h:i A'),
                'duration_minutes' => $onlineExam->duration_minutes,
                'is_published' => $onlineExam->is_published,
                'paper_published' => (bool) $onlineExam->exam?->is_published,
                'total_marks' => (float) $onlineExam->questions->sum('mark'),
                'questions' => $onlineExam->questions->map(fn ($q) => [
                    'id' => $q->id,
                    'question' => $q->question,
                    'mark' => $q->mark,
                    'options' => $q->options(),
                    'answer' => $q->correctOptions(),
                ]),
            ],
            'attempts' => $attempts->map(fn ($a) => [
                'id' => $a->id,
                'student' => $a->student?->name,
                'uid' => $a->student?->student_uid,
                'roll_no' => $a->student?->roll_no,
                'score' => $a->score,
                'total' => $a->total,
                'started_at' => $a->started_at?->format('d M Y, h:i A'),
                'submitted_at' => $a->submitted_at?->format('d M Y, h:i A'),
            ]),
        ]);
    }

    public function edit(Request $request, OnlineExam $onlineExam): Response
    {
        $request->merge([
            'class_id' => $request->query('class_id', $onlineExam->school_class_id),
            'subject_id' => $request->query('subject_id', $onlineExam->subject_id),
        ]);

        return Inertia::render('Admin/OnlineExams/Form', $this->formProps($request, $onlineExam));
    }

    public function update(Request $request, OnlineExam $onlineExam): RedirectResponse
    {
        $locked = $onlineExam->attempts()->exists();
        $data = $this->validated($request, ! $locked);
        $paper = Exam::findOrFail($data['exam_id']);
        $this->assertClassMatches($paper, (int) $data['school_class_id']);
        if (! $locked) {
            $this->assertHasMcqs($data['question_ids']);
        }

        DB::transaction(function () use ($data, $paper, $onlineExam, $locked) {
            $onlineExam->update([
                'exam_id' => $paper->id,
                'subject_id' => $data['subject_id'],
                'school_class_id' => $data['school_class_id'],
                'section_id' => $data['section_id'] ?: null,
                'academic_session_id' => $paper->academic_session_id,
                'title' => $data['title'],
                'instructions' => $data['instructions'] ?: null,
                'duration_minutes' => $data['duration_minutes'],
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
                'is_published' => (bool) ($data['is_published'] ?? false),
                'shuffle' => (bool) ($data['shuffle'] ?? true),
            ]);

            if (! $locked) {
                $this->grader->syncQuestions($onlineExam, $data['question_ids']);
            }
        });

        return redirect()->route('online-exams.show', $onlineExam)->with('success', 'Online exam updated.');
    }

    public function destroy(OnlineExam $onlineExam): RedirectResponse
    {
        $onlineExam->delete();

        return redirect()->route('online-exams.index')->with('success', 'Online exam deleted. Marks already saved on the marksheet stay there.');
    }

    /** @return array<string, mixed> */
    private function formProps(Request $request, ?OnlineExam $online = null): array
    {
        $classId = (int) $request->query('class_id');
        $subjectId = (int) $request->query('subject_id');

        $bank = ($classId && $subjectId)
            ? Question::query()
                ->whereIn('type', ['single', 'multi', 'true_false'])
                ->where(fn ($q) => $q->whereNull('school_class_id')->orWhere('school_class_id', $classId))
                ->where(fn ($q) => $q->whereNull('subject_id')->orWhere('subject_id', $subjectId))
                ->orderBy('id')
                ->limit(300)
                ->get()
                ->map(fn (Question $q) => [
                    'id' => $q->id,
                    'type' => $q->type,
                    'question' => $q->question,
                    'mark' => (float) $q->mark,
                ])
            : [];

        return [
            'online' => $online ? [
                'id' => $online->id,
                'title' => $online->title,
                'exam_id' => $online->exam_id,
                'subject_id' => $online->subject_id,
                'school_class_id' => $online->school_class_id,
                'section_id' => $online->section_id,
                'instructions' => $online->instructions,
                'duration_minutes' => $online->duration_minutes,
                'starts_at' => $online->starts_at?->format('Y-m-d\TH:i'),
                'ends_at' => $online->ends_at?->format('Y-m-d\TH:i'),
                'is_published' => $online->is_published,
                'shuffle' => $online->shuffle,
                'question_ids' => $online->questions()->pluck('source_question_id')->filter()->values(),
                'locked' => $online->attempts()->exists(),
            ] : null,
            'bank' => $bank,
            'filters' => ['class_id' => $classId ?: '', 'subject_id' => $subjectId ?: ''],
            'lookups' => Lookups::many(['exams', 'classes', 'sections', 'subjects']),
        ];
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, bool $requireQuestions = true): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'exam_id' => ['required', 'exists:exams,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'section_id' => ['nullable', 'exists:sections,id'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:300'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'is_published' => ['sometimes', 'boolean'],
            'shuffle' => ['sometimes', 'boolean'],
            'question_ids' => [$requireQuestions ? 'required' : 'nullable', 'array', $requireQuestions ? 'min:1' : 'min:0', 'max:100'],
            'question_ids.*' => ['integer', 'exists:questions,id'],
        ]);
    }

    /** @param  list<int>  $ids */
    private function assertHasMcqs(array $ids): void
    {
        $count = Question::query()->whereIn('id', $ids)->whereIn('type', ['single', 'multi', 'true_false'])->count();
        if ($count < 1) {
            throw ValidationException::withMessages(['question_ids' => 'Choose at least one MCQ question.']);
        }
    }

    private function assertClassMatches(Exam $paper, int $classId): void
    {
        if ($paper->school_class_id && (int) $paper->school_class_id !== $classId) {
            throw ValidationException::withMessages([
                'school_class_id' => 'The class must match the marksheet exam.',
            ]);
        }
    }
}
