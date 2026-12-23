<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\OnlineExam;
use App\Models\Question;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OnlineExamTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_score_is_saved_on_the_marksheet(): void
    {
        $session = AcademicSession::create(['name' => '2026', 'is_current' => true]);
        $class = SchoolClass::create(['name' => 'Six', 'position' => 6]);
        $other = SchoolClass::create(['name' => 'Seven', 'position' => 7]);
        $section = Section::create(['school_class_id' => $class->id, 'name' => 'A']);
        $subject = Subject::create(['name' => 'Bangla', 'school_class_id' => $class->id]);

        $student = Student::create([
            'name' => 'Rafi Ahmed',
            'gender' => 'male',
            'date_of_birth' => '2014-05-10',
            'father_name' => 'Karim',
            'father_phone' => '01711111111',
            'emergency_name' => 'Karim',
            'emergency_phone' => '01711111111',
            'academic_session_id' => $session->id,
            'school_class_id' => $class->id,
            'section_id' => $section->id,
            'roll_no' => 1,
            'status' => 'active',
        ]);
        $user = User::factory()->student()->create();
        $student->update(['user_id' => $user->id]);

        $outsider = Student::create([
            'name' => 'Other',
            'gender' => 'male',
            'date_of_birth' => '2014-05-10',
            'father_name' => 'Karim',
            'father_phone' => '01711111112',
            'emergency_name' => 'Karim',
            'emergency_phone' => '01711111112',
            'academic_session_id' => $session->id,
            'school_class_id' => $other->id,
            'roll_no' => 2,
            'status' => 'active',
        ]);
        $otherUser = User::factory()->student()->create();
        $outsider->update(['user_id' => $otherUser->id]);

        $right = Question::create([
            'type' => 'single', 'level' => 'easy', 'school_class_id' => $class->id, 'subject_id' => $subject->id,
            'question' => 'What is 2+2?', 'option_1' => '3', 'option_2' => '4', 'option_3' => '5', 'option_4' => '6',
            'answer' => '2', 'mark' => 2,
        ]);
        $wrong = Question::create([
            'type' => 'single', 'level' => 'easy', 'school_class_id' => $class->id, 'subject_id' => $subject->id,
            'question' => 'Capital of France?', 'option_1' => 'Dhaka', 'option_2' => 'Paris', 'option_3' => 'Rome', 'option_4' => 'Oslo',
            'answer' => '2', 'mark' => 3,
        ]);

        $paper = Exam::create([
            'name' => 'Half yearly',
            'academic_session_id' => $session->id,
            'school_class_id' => $class->id,
            'full_marks' => 100,
            'pass_marks' => 33,
            'is_published' => true,
        ]);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post('/online-exams', [
            'title' => 'Bangla MCQ',
            'exam_id' => $paper->id,
            'subject_id' => $subject->id,
            'school_class_id' => $class->id,
            'section_id' => '',
            'duration_minutes' => 20,
            'starts_at' => now()->subMinute()->format('Y-m-d H:i:s'),
            'ends_at' => now()->addHour()->format('Y-m-d H:i:s'),
            'is_published' => true,
            'shuffle' => false,
            'question_ids' => [$right->id, $wrong->id],
        ])->assertRedirect();

        $online = OnlineExam::first();
        $this->assertNotNull($online);
        $this->assertSame(5.0, (float) $online->questions()->sum('mark'));

        $this->actingAs($user)->get('/portal/online-exams')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('exams.0.title', 'Bangla MCQ')->where('exams.0.status', 'open'));

        $this->actingAs($otherUser)->get('/portal/online-exams/'.$online->id)->assertForbidden();

        $this->actingAs($user)->post('/portal/online-exams/'.$online->id.'/start')->assertRedirect();

        $this->actingAs($user)->get('/portal/online-exams/'.$online->id)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Portal/OnlineExamTake')
                ->where('mode', 'exam')
                ->has('questions', 2)
                ->missing('questions.0.correct')
            );

        $ids = $online->questions()->orderBy('position')->pluck('id');
        $this->actingAs($user)->post('/portal/online-exams/'.$online->id.'/submit', [
            'answers' => [
                $ids[0] => [2],
                $ids[1] => [1],
            ],
        ])->assertRedirect();

        $mark = ExamMark::where('exam_id', $paper->id)->where('student_id', $student->id)->where('subject_id', $subject->id)->first();
        $this->assertNotNull($mark);
        $this->assertSame(2.0, (float) $mark->mcq);
        $this->assertSame(2.0, (float) $mark->marks);
        $this->assertFalse($mark->is_absent);

        $this->actingAs($user)->post('/portal/online-exams/'.$online->id.'/submit', [
            'answers' => [$ids[0] => [1], $ids[1] => [2]],
        ])->assertRedirect();

        $mark->refresh();
        $this->assertSame(2.0, (float) $mark->mcq);
    }
}
