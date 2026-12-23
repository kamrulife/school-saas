<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\QuestionGroup;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class QuestionBankTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_open_question_bank_and_students_cannot(): void
    {
        $this->actingAs(User::factory()->teacher()->create())->get('/question-bank')->assertOk();
        $this->actingAs(User::factory()->student()->create())->get('/question-bank')->assertRedirect();
    }

    public function test_bangladesh_bank_imports_once_with_class_and_subject(): void
    {
        $six = SchoolClass::create(['name' => 'Class 6', 'position' => 9]);
        Subject::create(['name' => 'Mathematics', 'code' => 'MATH']);
        $science = Subject::create(['name' => 'Science', 'code' => 'SCI6', 'school_class_id' => $six->id]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/question-bank/import/bangladesh')->assertSessionHas('success');

        $count = Question::count();
        $this->assertGreaterThan(20, $count);
        $this->assertTrue(Question::where('school_class_id', $six->id)->where('subject_id', $science->id)->exists());
        $this->assertTrue(QuestionGroup::where('name', 'গণিত')->exists());
        $this->assertTrue(Question::where('type', 'true_false')->whereIn('answer', ['true', 'false'])->exists());
        $this->assertSame(0, Question::where('type', 'single')->whereNotIn('answer', ['1', '2', '3', '4'])->count());

        $this->actingAs($admin)->post('/question-bank/import/bangladesh')->assertSessionHas('success');
        $this->assertSame($count, Question::count());
    }

    public function test_school1_style_csv_import(): void
    {
        $class = SchoolClass::create(['name' => 'Class 7', 'position' => 10]);
        $csv = "\xEF\xBB\xBFquestion type,question group,question level,question,mark,option_1,option_2,option_3,option_4,answear\n"
            ."single_choice,Chapter 1,easy,2+2=?,1,3,4,5,6,option_2\n"
            ."multi_choice,Chapter 1,medium,Primes?,2,2,4,5,9,\"[\"\"option_1\"\",\"\"option_3\"\"]\"\n"
            ."true_false,GK,easy,Dhaka is the capital.,1,,,,,TRUE\n"
            ."descriptive,GK,hard,Explain photosynthesis.,5,,,,,Plants make food.\n"
            ."single_choice,GK,easy,Broken,1,a,b,c,d,option_9\n";

        $this->actingAs(User::factory()->admin()->create())->post('/question-bank/import/csv', [
            'file' => UploadedFile::fake()->createWithContent('q.csv', $csv),
            'school_class_id' => $class->id,
        ])->assertSessionHas('success');

        $this->assertSame(4, Question::where('school_class_id', $class->id)->count());
        $this->assertSame('2', Question::where('question', '2+2=?')->value('answer'));
        $this->assertSame('1,3', Question::where('question', 'Primes?')->value('answer'));
        $this->assertSame('true', Question::where('type', 'true_false')->value('answer'));
        $this->assertSame(2, QuestionGroup::count());
    }

    public function test_question_crud_and_bulk_delete(): void
    {
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)->post('/question-bank', [
            'type' => 'multi', 'level' => 'easy', 'question' => 'Even numbers?', 'mark' => 1,
            'option_1' => '2', 'option_2' => '3', 'option_3' => '4', 'option_4' => '5', 'answer' => ['3', '1'],
        ])->assertSessionHas('success');
        $q = Question::firstOrFail();
        $this->assertSame('1,3', $q->answer);

        $this->actingAs($teacher)->put("/question-bank/{$q->id}", [
            'type' => 'single', 'level' => 'hard', 'question' => 'Smallest even?', 'mark' => 2,
            'option_1' => '2', 'option_2' => '3', 'answer' => '1',
        ])->assertSessionHas('success');
        $this->assertSame('1', $q->fresh()->answer);

        $this->actingAs($teacher)->post('/question-bank', [
            'type' => 'single', 'level' => 'easy', 'question' => 'No answer', 'mark' => 1, 'option_1' => 'a', 'option_2' => 'b', 'answer' => '',
        ])->assertSessionHasErrors('answer');

        $other = Question::create(['type' => 'descriptive', 'level' => 'easy', 'question' => 'Essay', 'mark' => 5]);
        $this->actingAs($teacher)->post('/question-bank/bulk-delete', ['ids' => [$q->id, $other->id]])->assertSessionHas('success');
        $this->assertSame(0, Question::count());

        $this->actingAs($teacher)->get('/question-bank/sample')->assertOk();
    }
}
