<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Shift;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentManagementTest extends TestCase
{
    use RefreshDatabase;

    private AcademicSession $session;

    private SchoolClass $six;

    private Section $sectionA;

    private Shift $morning;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('students');
        Storage::fake('local');

        $this->session = AcademicSession::create(['name' => '2026', 'is_current' => true]);
        $this->six = SchoolClass::create(['name' => 'Six', 'position' => 6]);
        $this->sectionA = Section::create(['school_class_id' => $this->six->id, 'name' => 'A']);
        $this->morning = Shift::create(['name' => 'Morning']);
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Rafi Ahmed',
            'name_bn' => 'রাফি আহমেদ',
            'gender' => 'male',
            'date_of_birth' => '2014-05-10',
            'blood_group' => 'B+',
            'father_name' => 'Karim Ahmed',
            'father_nid' => '1234567890',
            'father_phone' => '01711111111',
            'mother_name' => 'Rina Ahmed',
            'emergency_name' => 'Uncle',
            'emergency_phone' => '01811111111',
            'previous_school' => 'Sunrise School',
            'previous_class' => 'Five',
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->six->id,
            'section_id' => $this->sectionA->id,
            'shift_id' => $this->morning->id,
            'roll_no' => 1,
            'status' => 'active',
        ], $overrides);
    }

    private function makeStudent(array $overrides = []): Student
    {
        $this->actingAs($this->admin())->post('/students', $this->payload($overrides))->assertSessionHasNoErrors();

        return Student::latest('id')->first();
    }

    /* ----------------------------- access control ---------------------------- */

    public function test_roles_control_who_can_see_and_change_students(): void
    {
        $student = Student::create([...collect($this->payload())->except(['remove_photo'])->all()]);

        foreach (['teacher', 'accountant'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->get('/students')->assertOk();
            $this->get("/students/{$student->id}")->assertOk();
            $this->get('/students/create')->assertRedirect('/dashboard');
            $this->post('/students', $this->payload())->assertRedirect('/dashboard');
            $this->delete("/students/{$student->id}")->assertRedirect('/dashboard');
            $this->get('/academics')->assertRedirect('/dashboard');
        }

        $plain = User::factory()->create(['role' => 'staff']);
        $this->actingAs($plain)->get('/students')->assertRedirect('/dashboard');

        $this->assertModelExists($student);
        auth()->logout();
        $this->get('/students')->assertRedirect('/admin');
    }

    /* -------------------------------- academics ------------------------------ */

    public function test_admin_manages_academic_setup(): void
    {
        $this->actingAs($this->admin());

        // Only one session can be current.
        $this->post('/academics/session', ['name' => '2027', 'is_current' => true])->assertSessionHasNoErrors();
        $this->assertSame(['2027'], AcademicSession::where('is_current', true)->pluck('name')->all());

        $this->post('/academics/class', ['name' => 'Seven', 'position' => 7])->assertSessionHasNoErrors();
        $seven = SchoolClass::where('name', 'Seven')->first();
        $this->post('/academics/section', ['school_class_id' => $seven->id, 'name' => 'B'])->assertSessionHasNoErrors();
        $this->post('/academics/section', ['school_class_id' => $seven->id, 'name' => 'B'])->assertSessionHasErrors('name'); // duplicate
        $this->post('/academics/shift', ['name' => 'Day'])->assertSessionHasNoErrors();
        $this->post('/academics/subject', ['name' => 'Math', 'code' => 'MAT', 'school_class_id' => $seven->id])->assertSessionHasNoErrors();
        $this->post('/academics/subject', ['name' => 'English'])->assertSessionHasNoErrors(); // all classes

        $this->put("/academics/class/{$seven->id}", ['name' => 'Class Seven', 'position' => 7])->assertSessionHasNoErrors();
        $this->assertSame('Class Seven', $seven->fresh()->name);

        $this->post('/academics/unknown', ['name' => 'x'])->assertNotFound();

        $this->get('/academics')->assertOk()->assertInertia(fn ($p) => $p
            ->component('Admin/Academics/Index')->has('sessions', 2)->has('classes', 2)->has('sections', 2)->has('shifts', 2)->has('subjects', 2));
    }

    public function test_in_use_class_and_session_cannot_be_deleted(): void
    {
        $this->makeStudent();

        $this->delete("/academics/class/{$this->six->id}")->assertSessionHas('error');
        $this->delete("/academics/session/{$this->session->id}")->assertSessionHas('error');
        $this->assertModelExists($this->six);
        $this->assertModelExists($this->session);

        // An unused one deletes fine.
        $shift = Shift::create(['name' => 'Evening']);
        $this->delete("/academics/shift/{$shift->id}")->assertSessionHas('success');
        $this->assertModelMissing($shift);
    }

    /* --------------------------------- students ------------------------------- */

    public function test_admin_creates_a_student_with_photo_and_generated_uid(): void
    {
        $this->actingAs($this->admin());

        $this->post('/students', $this->payload(['photo' => UploadedFile::fake()->image('me.jpg', 900, 600)]))
            ->assertSessionHasNoErrors();

        $student = Student::first();
        $this->assertSame(date('y').'00001', $student->student_uid);
        $this->assertSame('B+', $student->blood_group);
        $this->assertSame('1234567890', $student->father_nid);
        $this->assertStringEndsWith('.webp', $student->photo);

        $bytes = Storage::disk('students')->get($student->photo);
        $this->assertSame('WEBP', substr($bytes, 8, 4));
        [$w, $h] = getimagesizefromstring($bytes);
        $this->assertSame($w, $h);
        $this->assertLessThanOrEqual(200 * 1024, strlen($bytes));

        $this->get("/students/{$student->id}")->assertInertia(fn ($p) => $p
            ->component('Admin/Students/Show')->where('student.class_name', 'Six')->where('student.section_name', 'A')->where('student.session_name', '2026'));
    }

    public function test_student_validation(): void
    {
        $this->actingAs($this->admin());
        $other = SchoolClass::create(['name' => 'Seven', 'position' => 7]);
        $otherSection = Section::create(['school_class_id' => $other->id, 'name' => 'Z']);

        $this->post('/students', $this->payload(['name' => '']))->assertSessionHasErrors('name');
        $this->post('/students', $this->payload(['emergency_phone' => '']))->assertSessionHasErrors('emergency_phone');
        $this->post('/students', $this->payload(['father_nid' => '123']))->assertSessionHasErrors('father_nid');
        $this->post('/students', $this->payload(['date_of_birth' => date('Y-m-d', strtotime('+1 day'))]))->assertSessionHasErrors('date_of_birth');
        $this->post('/students', $this->payload(['gender' => 'robot']))->assertSessionHasErrors('gender');
        $this->post('/students', $this->payload(['blood_group' => 'Z+']))->assertSessionHasErrors('blood_group');
        $this->post('/students', $this->payload(['section_id' => $otherSection->id]))->assertSessionHasErrors('section_id'); // wrong class
        $this->post('/students', $this->payload(['photo' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')]))->assertSessionHasErrors('photo');

        $this->assertSame(0, Student::count());
    }

    public function test_roll_number_is_unique_per_class_and_section(): void
    {
        $first = $this->makeStudent();

        $this->post('/students', $this->payload(['name' => 'Second']))->assertSessionHasErrors('roll_no');
        $this->post('/students', $this->payload(['name' => 'Second', 'roll_no' => 2]))->assertSessionHasNoErrors();

        // Editing a student keeps its own roll number.
        $this->put("/students/{$first->id}", $this->payload(['name' => 'Rafi Updated']))->assertSessionHasNoErrors();
        $this->assertSame('Rafi Updated', $first->fresh()->name);

        // The edit form posts multipart as POST + _method (PHP cannot parse a PUT file body).
        $this->post("/students/{$first->id}", [...$this->payload(['name' => 'Rafi Spoofed']), '_method' => 'put'])->assertSessionHasNoErrors();
        $this->assertSame('Rafi Spoofed', $first->fresh()->name);
    }

    public function test_update_can_replace_and_remove_the_photo(): void
    {
        $this->actingAs($this->admin());
        $this->post('/students', $this->payload(['photo' => UploadedFile::fake()->image('a.png', 300, 300)]));
        $student = Student::first();
        $first = $student->photo;

        $this->put("/students/{$student->id}", $this->payload(['photo' => UploadedFile::fake()->image('b.png', 300, 300)]));
        Storage::disk('students')->assertMissing($first);
        Storage::disk('students')->assertExists($student->fresh()->photo);

        $current = $student->fresh()->photo;
        $this->put("/students/{$student->id}", $this->payload(['remove_photo' => true]));
        Storage::disk('students')->assertMissing($current);
        $this->assertNull($student->fresh()->photo);
    }

    public function test_search_and_filters(): void
    {
        $this->makeStudent();
        $this->post('/students', $this->payload(['name' => 'Nadia Khan', 'gender' => 'female', 'roll_no' => 57, 'father_phone' => '01999999999']));

        $this->get('/students?q=Nadia')->assertInertia(fn ($p) => $p->has('students', 1)->where('students.0.name', 'Nadia Khan'));
        $this->get('/students?q=01999999999')->assertInertia(fn ($p) => $p->has('students', 1));
        $this->get('/students?q=57')->assertInertia(fn ($p) => $p->has('students', 1)->where('students.0.roll_no', 57)); // roll
        $this->get('/students')->assertInertia(fn ($p) => $p->has('students', 2)->where('filters.session_id', $this->session->id));
        $this->get('/students?status=inactive')->assertInertia(fn ($p) => $p->has('students', 0));
        $this->get("/students?class_id={$this->six->id}&section_id={$this->sectionA->id}")->assertInertia(fn ($p) => $p->has('students', 2));
        $this->get('/students?q=Nadia')->assertInertia(fn ($p) => $p
            ->where('students.0.guardian_name', 'Karim Ahmed')
            ->where('students.0.fees_percent', 0)
            ->has('students.0.age'));
    }

    public function test_admin_can_bulk_delete_students(): void
    {
        $first = $this->makeStudent();
        $this->post('/students', $this->payload(['name' => 'Second', 'roll_no' => 2]));
        $second = \App\Models\Student::where('name', 'Second')->first();

        $this->post('/students/bulk-delete', ['ids' => [$first->id, $second->id]])
            ->assertRedirect('/students');

        $this->assertDatabaseMissing('students', ['id' => $first->id]);
        $this->assertDatabaseMissing('students', ['id' => $second->id]);
    }

    public function test_admin_generates_student_logins_that_work_with_the_student_id(): void
    {
        $student = $this->makeStudent();

        $this->post('/student-logins', ['kind' => 'student', 'mode' => 'missing', 'ids' => [$student->id]])
            ->assertSessionHasNoErrors();

        $user = $student->fresh()->user;
        $this->assertSame($student->student_uid, $user->username);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $user->portal_password);

        $this->get('/student-logins')->assertInertia(fn ($p) => $p
            ->component('Admin/Students/Logins')
            ->where('rows.0.student.username', $student->student_uid)
            ->where('rows.0.student.password', $user->portal_password));

        $password = $user->portal_password;
        $this->post('/logout');
        $this->post('/student-login', ['email' => $student->student_uid, 'password' => $password])
            ->assertRedirect('/portal');
        $this->assertAuthenticatedAs($user);

        $user->update(['password' => 'my-own-secret']);
        $this->assertNull($user->fresh()->portal_password);
    }

    public function test_documents_are_private_and_role_protected(): void
    {
        $student = $this->makeStudent();

        $this->post("/students/{$student->id}/documents", [
            'type' => 'birth_certificate',
            'file' => UploadedFile::fake()->create('bc.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $doc = $student->documents()->first();
        $this->assertSame('Birth certificate', $doc->title);
        Storage::disk('local')->assertExists($doc->path);

        $this->get("/students/{$student->id}/documents/{$doc->id}")->assertOk();

        // Teachers can open it, plain staff and guests cannot.
        $this->actingAs(User::factory()->create(['role' => 'teacher']))->get("/students/{$student->id}/documents/{$doc->id}")->assertOk();
        $this->actingAs(User::factory()->create(['role' => 'staff']))->get("/students/{$student->id}/documents/{$doc->id}")->assertRedirect('/dashboard');
        $this->actingAs(User::factory()->create(['role' => 'teacher']))->post("/students/{$student->id}/documents", [
            'type' => 'other', 'file' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
        ])->assertRedirect('/dashboard');

        // A document can't be fetched through another student's URL.
        $other = Student::create([...collect($this->payload(['roll_no' => 9, 'name' => 'Other']))->all()]);
        $this->actingAs($this->admin())->get("/students/{$other->id}/documents/{$doc->id}")->assertNotFound();

        // Bad type / file rejected.
        $this->post("/students/{$student->id}/documents", ['type' => 'virus', 'file' => UploadedFile::fake()->create('x.exe', 10)])
            ->assertSessionHasErrors(['type', 'file']);

        // Delete removes the file.
        $this->delete("/students/{$student->id}/documents/{$doc->id}")->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($doc->path);
    }

    public function test_deleting_a_student_cleans_up_files(): void
    {
        $this->actingAs($this->admin());
        $this->post('/students', $this->payload(['photo' => UploadedFile::fake()->image('a.png', 200, 200)]));
        $student = Student::first();
        $this->post("/students/{$student->id}/documents", ['type' => 'other', 'file' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]);
        $path = $student->documents()->first()->path;
        $photo = $student->photo;

        $this->delete("/students/{$student->id}")->assertRedirect('/students');

        $this->assertModelMissing($student);
        Storage::disk('students')->assertMissing($photo);
        Storage::disk('local')->assertMissing($path);
    }
}
