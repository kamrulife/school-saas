<?php

namespace App\Services;

use App\Models\ExamMark;
use App\Models\OnlineExam;
use App\Models\OnlineExamAttempt;
use App\Models\OnlineExamQuestion;
use App\Models\Question;
use Illuminate\Support\Collection;

class OnlineExamGrader
{
    /** Copy choice questions from the bank onto the paper. */
    public function syncQuestions(OnlineExam $exam, array $questionIds): void
    {
        $questions = Question::query()
            ->whereIn('id', $questionIds)
            ->whereIn('type', ['single', 'multi', 'true_false'])
            ->get()
            ->keyBy('id');

        $exam->questions()->delete();

        $position = 0;
        foreach ($questionIds as $id) {
            $source = $questions->get((int) $id);
            if (! $source) {
                continue;
            }

            $position++;
            [$options, $answer] = $this->snapshot($source);

            $exam->questions()->create([
                'source_question_id' => $source->id,
                'type' => $source->type === 'true_false' ? 'single' : $source->type,
                'question' => $source->question,
                'option_1' => $options[1] ?? null,
                'option_2' => $options[2] ?? null,
                'option_3' => $options[3] ?? null,
                'option_4' => $options[4] ?? null,
                'answer' => $answer,
                'mark' => $source->mark > 0 ? $source->mark : 1,
                'position' => $position,
            ]);
        }
    }

    /**
     * @param  array<int|string, array<int, mixed>>  $answers
     */
    public function grade(OnlineExamAttempt $attempt, array $answers): OnlineExamAttempt
    {
        if ($attempt->isSubmitted()) {
            return $attempt;
        }

        $exam = $attempt->onlineExam()->with('questions')->first();
        $score = 0.0;
        $review = [];

        foreach ($exam->questions as $question) {
            $given = $this->normalize($answers[$question->id] ?? $answers[(string) $question->id] ?? []);
            $correct = $question->correctOptions();
            sort($correct);
            $right = $given !== [] && $given === $correct;
            $earned = $right ? (float) $question->mark : 0.0;
            $score += $earned;
            $review[] = [
                'id' => $question->id,
                'given' => $given,
                'correct' => $correct,
                'right' => $right,
                'mark' => $earned,
            ];
        }

        $total = (float) $exam->questions->sum('mark');

        $attempt->forceFill([
            'answers' => $answers,
            'review' => $review,
            'score' => $score,
            'total' => $total,
            'submitted_at' => now(),
        ])->save();

        $this->writeMarksheet($exam, $attempt->student_id, $score);

        return $attempt->refresh();
    }

    public function writeMarksheet(OnlineExam $exam, int $studentId, float $score): void
    {
        $mark = ExamMark::query()->firstOrNew([
            'exam_id' => $exam->exam_id,
            'student_id' => $studentId,
            'subject_id' => $exam->subject_id,
        ]);

        $mark->mcq = $score;
        $mark->is_absent = false;
        $mark->marks = (float) $mark->cq + $score + (float) $mark->practical;
        $mark->save();
    }

    /** @return Collection<int, OnlineExamQuestion> */
    public function orderedQuestions(OnlineExam $exam, ?OnlineExamAttempt $attempt): Collection
    {
        $questions = $exam->questions;
        $order = $attempt?->question_order;
        if (! is_array($order) || $order === []) {
            return $questions->values();
        }

        $byId = $questions->keyBy('id');

        return collect($order)->map(fn ($id) => $byId->get($id))->filter()->values();
    }

    /** @return array{0: array<int, string>, 1: string} */
    private function snapshot(Question $source): array
    {
        if ($source->type === 'true_false') {
            $true = in_array(strtolower((string) $source->answer), ['true', '1', 't'], true);

            return [[1 => 'True', 2 => 'False'], $true ? '1' : '2'];
        }

        return [
            [
                1 => $source->option_1,
                2 => $source->option_2,
                3 => $source->option_3,
                4 => $source->option_4,
            ],
            implode(',', $source->correctOptions()),
        ];
    }

    /** @return list<int> */
    private function normalize(mixed $value): array
    {
        $numbers = array_map('intval', (array) $value);
        $numbers = array_values(array_unique(array_filter($numbers, fn ($n) => $n >= 1 && $n <= 4)));
        sort($numbers);

        return $numbers;
    }
}
