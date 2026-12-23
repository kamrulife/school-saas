<?php

namespace App\Http\Controllers;

use App\Models\OnlineExam;
use App\Models\OnlineExamAttempt;
use App\Models\Student;
use App\Services\OnlineExamGrader;
use App\Services\PortalData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PortalOnlineExamController extends Controller
{
    public function __construct(
        private readonly PortalData $portal,
        private readonly OnlineExamGrader $grader,
    ) {}

    public function index(Request $request): Response
    {
        $ctx = $this->portal->resolve($request);
        $student = $ctx['student'];

        return Inertia::render('Portal/OnlineExams', [
            'children' => $this->portal->childrenPayload($ctx['children']),
            'selected' => $ctx['selected'],
            'student' => $this->portal->studentCard($student),
            'application' => $ctx['application'],
            'exams' => $student ? $this->listing($student) : [],
        ]);
    }

    public function show(Request $request, OnlineExam $onlineExam): Response
    {
        $ctx = $this->portal->resolve($request);
        $student = $this->studentOrAbort($ctx['student'], $onlineExam);
        $attempt = $this->closeIfExpired($onlineExam, $student);

        $mode = 'intro';
        if ($attempt?->isSubmitted()) {
            $mode = 'result';
        } elseif ($attempt) {
            $mode = 'exam';
        }

        $questions = $mode === 'intro'
            ? []
            : $this->grader->orderedQuestions($onlineExam, $attempt)->map(function ($question) use ($mode, $attempt) {
                $row = [
                    'id' => $question->id,
                    'type' => $question->type,
                    'question' => $question->question,
                    'mark' => $question->mark,
                    'options' => $question->options(),
                ];
                if ($mode === 'result') {
                    $review = collect($attempt->review ?? [])->firstWhere('id', $question->id);
                    $row['given'] = $review['given'] ?? [];
                    $row['correct'] = $review['correct'] ?? [];
                    $row['right'] = (bool) ($review['right'] ?? false);
                }

                return $row;
            })->values();

        return Inertia::render('Portal/OnlineExamTake', [
            'children' => $this->portal->childrenPayload($ctx['children']),
            'selected' => $ctx['selected'],
            'student' => $this->portal->studentCard($student),
            'application' => $ctx['application'],
            'mode' => $mode,
            'exam' => $this->summary($onlineExam, $attempt),
            'questions' => $questions,
            'answers' => $mode === 'exam' ? ($attempt->answers ?? []) : [],
        ]);
    }

    public function start(Request $request, OnlineExam $onlineExam): RedirectResponse
    {
        $ctx = $this->portal->resolve($request);
        $student = $this->studentOrAbort($ctx['student'], $onlineExam);
        $attempt = $this->closeIfExpired($onlineExam, $student);

        if ($attempt?->isSubmitted()) {
            return redirect()->route('portal.online-exams.show', $this->withStudent($onlineExam, $ctx['selected']));
        }

        abort_unless($onlineExam->isOpen(), 403, 'এই পরীক্ষা এখন খোলা নেই।');

        if (! $attempt) {
            $ids = $onlineExam->questions()->pluck('id')->all();
            if ($onlineExam->shuffle) {
                shuffle($ids);
            }
            $deadline = now()->addMinutes($onlineExam->duration_minutes);
            if ($deadline->greaterThan($onlineExam->ends_at)) {
                $deadline = $onlineExam->ends_at->copy();
            }

            OnlineExamAttempt::create([
                'online_exam_id' => $onlineExam->id,
                'student_id' => $student->id,
                'started_at' => now(),
                'deadline_at' => $deadline,
                'question_order' => $ids,
            ]);
        }

        return redirect()->route('portal.online-exams.show', $this->withStudent($onlineExam, $ctx['selected']));
    }

    public function submit(Request $request, OnlineExam $onlineExam): RedirectResponse
    {
        $ctx = $this->portal->resolve($request);
        $student = $this->studentOrAbort($ctx['student'], $onlineExam);
        $attempt = OnlineExamAttempt::query()
            ->where('online_exam_id', $onlineExam->id)
            ->where('student_id', $student->id)
            ->first();

        abort_unless($attempt, 403);
        if ($attempt->isSubmitted()) {
            return redirect()->route('portal.online-exams.show', $this->withStudent($onlineExam, $ctx['selected']));
        }

        $data = $request->validate([
            'answers' => ['nullable', 'array'],
            'answers.*' => ['array'],
            'answers.*.*' => ['integer', 'between:1,4'],
        ]);

        $this->grader->grade($attempt, $data['answers'] ?? []);

        return redirect()
            ->route('portal.online-exams.show', $this->withStudent($onlineExam, $ctx['selected']))
            ->with('success', 'পরীক্ষা জমা হয়েছে। নম্বর মার্কশিটে যোগ হয়েছে।');
    }

    /** @return list<array<string, mixed>> */
    private function listing(Student $student): array
    {
        return OnlineExam::query()
            ->with(['subject:id,name', 'exam:id,name'])
            ->withCount('questions')
            ->withSum('questions as total_marks', 'mark')
            ->where('is_published', true)
            ->where('school_class_id', $student->school_class_id)
            ->where(fn ($q) => $q->whereNull('section_id')->orWhere('section_id', $student->section_id))
            ->when($student->academic_session_id, fn ($q) => $q->where(fn ($q) => $q->whereNull('academic_session_id')->orWhere('academic_session_id', $student->academic_session_id)))
            ->orderBy('starts_at')
            ->get()
            ->map(function (OnlineExam $exam) use ($student) {
                $attempt = $this->closeIfExpired($exam, $student);
                $status = 'open';
                if ($attempt?->isSubmitted()) {
                    $status = 'submitted';
                } elseif (now()->lt($exam->starts_at)) {
                    $status = 'upcoming';
                } elseif (now()->gt($exam->ends_at)) {
                    $status = 'closed';
                }

                return [
                    'id' => $exam->id,
                    'title' => $exam->title,
                    'subject' => $exam->subject?->name,
                    'paper' => $exam->exam?->name,
                    'starts_at' => $exam->starts_at?->format('d M Y, h:i A'),
                    'ends_at' => $exam->ends_at?->format('d M Y, h:i A'),
                    'duration_minutes' => $exam->duration_minutes,
                    'questions_count' => $exam->questions_count,
                    'total_marks' => (float) $exam->total_marks,
                    'status' => $status,
                    'score' => $attempt?->score,
                    'total' => $attempt?->total,
                ];
            })
            ->all();
    }

    private function studentOrAbort(?Student $student, OnlineExam $exam): Student
    {
        abort_unless($student && $exam->is_published && $exam->accepts($student), 403);

        return $student;
    }

    private function closeIfExpired(OnlineExam $exam, Student $student): ?OnlineExamAttempt
    {
        $attempt = OnlineExamAttempt::query()
            ->where('online_exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->first();

        if ($attempt && ! $attempt->isSubmitted() && now()->greaterThan($attempt->deadline_at->copy()->addSeconds(20))) {
            $this->grader->grade($attempt, $attempt->answers ?? []);
            $attempt->refresh();
        }

        return $attempt;
    }

    /** @return array<string, mixed> */
    private function summary(OnlineExam $exam, ?OnlineExamAttempt $attempt): array
    {
        $exam->loadMissing(['subject:id,name', 'exam:id,name,is_published']);
        $exam->loadCount('questions');

        return [
            'id' => $exam->id,
            'title' => $exam->title,
            'subject' => $exam->subject?->name,
            'paper' => $exam->exam?->name,
            'instructions' => $exam->instructions,
            'duration_minutes' => $exam->duration_minutes,
            'starts_at' => $exam->starts_at?->format('d M Y, h:i A'),
            'ends_at' => $exam->ends_at?->format('d M Y, h:i A'),
            'questions_count' => $exam->questions_count,
            'total_marks' => (float) $exam->questions()->sum('mark'),
            'open' => $exam->isOpen(),
            'deadline_at' => $attempt?->deadline_at?->toIso8601String(),
            'score' => $attempt?->score,
            'total' => $attempt?->total,
            'paper_published' => (bool) $exam->exam?->is_published,
        ];
    }

    /** @return array<string, mixed> */
    private function withStudent(OnlineExam $exam, ?int $studentId): array
    {
        return ['onlineExam' => $exam->id, 'student_id' => $studentId];
    }
}
