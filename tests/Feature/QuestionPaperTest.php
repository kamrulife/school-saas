<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\QuestionPaper;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuestionPaperTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_build_paper_from_bank_and_print(): void
    {
        $teacher = User::factory()->teacher()->create();

        $q1 = Question::create([
            'type' => 'single',
            'level' => 'easy',
            'question' => '২ + ২ = ?',
            'option_1' => '৩',
            'option_2' => '৪',
            'option_3' => '৫',
            'option_4' => '৬',
            'answer' => '2',
            'mark' => 1,
            'created_by' => $teacher->id,
        ]);
        $q2 = Question::create([
            'type' => 'descriptive',
            'level' => 'medium',
            'question' => 'একটি অনুচ্ছেদ লেখো।',
            'answer' => null,
            'mark' => 5,
            'created_by' => $teacher->id,
        ]);

        $this->actingAs($teacher)->get('/question-papers')->assertOk()
            ->assertInertia(fn ($page) => $page->component('Admin/QuestionPapers/Index'));

        $this->actingAs($teacher)->get('/question-papers/create')->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/QuestionPapers/Build')
                ->has('bank', 2));

        $this->actingAs($teacher)->post('/question-papers', [
            'title' => 'গণিত কুইজ',
            'duration_minutes' => 45,
            'instructions' => 'সব প্রশ্নের উত্তর দাও',
            'question_ids' => [$q1->id, $q2->id],
            'is_published' => true,
        ])->assertRedirect();

        $paper = QuestionPaper::query()->first();
        $this->assertNotNull($paper);
        $this->assertSame('গণিত কুইজ', $paper->title);
        $this->assertSame(6, $paper->full_marks);
        $this->assertCount(2, $paper->items);

        $this->actingAs($teacher)->get('/print/question-papers/'.$paper->id)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Print/QuestionPaper')
                ->where('paper.title', 'গণিত কুইজ')
                ->has('paper.items', 2)
                ->where('paper.items.0.answer', null));

        $this->actingAs($teacher)->get('/print/question-papers/'.$paper->id.'?answers=1')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('paper.with_answers', true)
                ->where('paper.items.0.answer', 'খ) ৪'));
    }

    public function test_student_cannot_access_question_papers(): void
    {
        $this->actingAs(User::factory()->student()->create())
            ->get('/question-papers')
            ->assertRedirect();
    }
}
