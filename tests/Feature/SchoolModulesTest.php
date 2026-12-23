<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\AdmissionApplication;
use App\Models\Employee;
use App\Models\Exam;
use App\Models\ExamRoutine;
use App\Models\FeeHead;
use App\Models\Invoice;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SchoolModulesTest extends TestCase
{
    use RefreshDatabase;

    private AcademicSession $session;

    private SchoolClass $six;

    private SchoolClass $seven;

    private Section $sectionA;

    private Subject $bangla;

    protected function setUp(): void
    {
        parent::setUp();

        $this->session = AcademicSession::create(['name' => '2026', 'is_current' => true]);
        $this->six = SchoolClass::create(['name' => 'Six', 'position' => 6]);
        $this->seven = SchoolClass::create(['name' => 'Seven', 'position' => 7]);
        $this->sectionA = Section::create(['school_class_id' => $this->six->id, 'name' => 'A']);
        $this->bangla = Subject::create(['name' => 'Bangla', 'school_class_id' => $this->six->id]);
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function student(array $overrides = []): Student
    {
        return Student::create(array_merge([
            'name' => 'Rafi Ahmed',
            'gender' => 'male',
            'date_of_birth' => '2014-05-10',
            'father_name' => 'Karim',
            'father_phone' => '01711111111',
            'emergency_name' => 'Karim',
            'emergency_phone' => '01711111111',
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->six->id,
            'section_id' => $this->sectionA->id,
            'roll_no' => 1,
            'status' => 'active',
        ], $overrides));
    }

    public function test_public_can_apply_and_admin_can_admit(): void
    {
        $this->post('/apply', [
            'name' => 'Nila Akter',
            'gender' => 'female',
            'date_of_birth' => '2015-01-02',
            'father_name' => 'Hasan',
            'father_phone' => '01811111111',
            'school_class_id' => $this->six->id,
        ])->assertRedirect();

        $application = AdmissionApplication::first();
        $this->assertNotNull($application);
        $this->assertSame('pending', $application->status);
        $this->assertStringStartsWith('ADM-', $application->ref_no);

        $this->actingAs($this->admin())
            ->post("/admissions/{$application->id}/approve", [
                'academic_session_id' => $this->session->id,
                'section_id' => $this->sectionA->id,
            ])
            ->assertRedirect();

        $application->refresh();
        $this->assertSame('approved', $application->status);
        $this->assertNotNull($application->student_id);
        $student = \App\Models\Student::find($application->student_id);
        $this->assertSame('Nila Akter', $student->name);
        $this->assertNotNull($student->roll_no);
        $this->assertGreaterThanOrEqual(1, (int) $student->roll_no);

        $this->actingAs($this->admin())
            ->get(route('print.student-file', $student))
            ->assertOk()
            ->assertSee('Student File', false)
            ->assertSee('Nila Akter', false);

        $this->actingAs($this->admin())
            ->get(route('print.student-file.pdf', $student))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_fee_invoice_and_payment(): void
    {
        $student = $this->student();
        $head = FeeHead::create(['name' => 'Tuition', 'amount' => 500, 'frequency' => 'monthly']);
        $admin = $this->admin();

        $this->actingAs($admin)->post('/fees', [
            'student_id' => $student->id,
            'fee_head_id' => $head->id,
            'period' => '2026-10',
        ])->assertSessionHasNoErrors();

        $invoice = Invoice::first();
        $this->assertSame(500.0, $invoice->due());

        $this->actingAs($admin)->post("/fees/{$invoice->id}/pay", [
            'amount' => 200,
            'method' => 'bkash',
            'reference' => 'TXN1',
            'paid_on' => '2026-10-11',
        ])->assertSessionHasNoErrors();

        $invoice->refresh();
        $this->assertSame('partial', $invoice->status);
        $this->assertSame(300.0, $invoice->due());
        $this->assertDatabaseHas('transactions', ['category' => 'Fees', 'amount' => 200]);
    }

    public function test_marks_gpa_and_promotion(): void
    {
        $student = $this->student();
        $exam = Exam::create([
            'name' => 'First Terminal',
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->six->id,
            'full_marks' => 100,
            'pass_marks' => 33,
            'is_published' => true,
        ]);

        $admin = $this->admin();

        $this->actingAs($admin)->post('/marks', [
            'exam_id' => $exam->id,
            'subject_id' => $this->bangla->id,
            'rows' => [['student_id' => $student->id, 'marks' => 85, 'is_absent' => false]],
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->get("/results?exam_id={$exam->id}&class_id={$this->six->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Admin/Results/Index')
                ->where('rows.0.gpa', 5)
                ->where('rows.0.passed', true));

        $this->actingAs($admin)->post('/promotions', [
            'student_ids' => [$student->id],
            'to_session_id' => $this->session->id,
            'to_class_id' => $this->seven->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame($this->seven->id, $student->fresh()->school_class_id);
        $this->assertDatabaseHas('student_promotions', ['student_id' => $student->id, 'to_class_id' => $this->seven->id]);
    }

    public function test_surokkhait_gateway_sends_and_records_failures(): void
    {
        Http::fake([
            'surokkhait.com/api/smsapi*' => Http::sequence()
                ->push(['response_code' => 202, 'success_message' => 'SMS Submitted Successfully'])
                ->push(['response_code' => 1007, 'error_message' => 'Balance Insufficient']),
        ]);
        $admin = $this->admin();

        $this->actingAs($admin)->post('/sms/settings', ['gateway' => 'surokkhait', 'api_key' => 'secret-key'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('settings', ['key' => 'sms_api_key', 'value' => 'secret-key']);

        $this->get('/sms/settings')->assertInertia(fn ($p) => $p
            ->component('Admin/Sms/Settings')
            ->where('configured', true));

        $this->post('/sms', ['scope' => 'number', 'phone' => '01711-111111', 'type' => 'manual', 'message' => 'পরীক্ষা'])->assertSessionHasNoErrors();
        $this->post('/sms', ['scope' => 'number', 'phone' => '01711111111', 'type' => 'manual', 'message' => 'Hello'])->assertSessionHas('error');

        $this->assertDatabaseHas('sms_logs', ['message' => 'পরীক্ষা', 'status' => 'sent']);
        $this->assertDatabaseHas('sms_logs', ['message' => 'Hello', 'status' => 'failed']);

        $this->post('/sms/settings/toggle', ['enabled' => false])->assertSessionHas('success');
        $this->post('/sms', ['scope' => 'number', 'phone' => '01711111111', 'type' => 'manual', 'message' => 'Off now'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('sms_logs', ['message' => 'Off now', 'status' => 'logged']);
        $this->post('/sms/settings/toggle', ['enabled' => true])->assertSessionHas('success');
        $this->get('/sms/settings')->assertInertia(fn ($p) => $p->where('configured', true)->where('settings.api_key', 'secret-key'));

        Http::assertSent(fn ($request) => str_contains($request->url(), 'surokkhait.com/api/smsapi')
            && $request['number'] === '01711111111'
            && $request['api_key'] === 'secret-key'
            && $request['type'] === 'text');
    }

    public function test_attendance_and_sms_outbox(): void
    {
        $student = $this->student();
        $admin = $this->admin();

        $this->actingAs($admin)->post('/attendance', [
            'date' => '2026-10-11',
            'notify' => true,
            'rows' => [['student_id' => $student->id, 'status' => 'absent']],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('attendances', ['student_id' => $student->id, 'status' => 'absent']);
        $this->assertDatabaseHas('sms_logs', ['student_id' => $student->id, 'type' => 'absence', 'status' => 'logged']);

        $this->actingAs($admin)->post('/attendance/scan', [
            'code' => 'STU:'.$student->student_uid,
            'date' => '2026-10-11',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('attendances', ['student_id' => $student->id, 'status' => 'present', 'source' => 'scan']);
    }

    public function test_generic_resource_and_role_gates(): void
    {
        $admin = $this->admin();
        $teacher = User::factory()->teacher()->create();
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($admin)->post('/r/fee-heads', [
            'name' => 'Exam fee',
            'amount' => 150,
            'frequency' => 'yearly',
        ])->assertSessionHasNoErrors();

        $this->actingAs($teacher)->get('/r/exams')->assertOk();
        $this->actingAs($teacher)->get('/fees')->assertRedirect('/dashboard');
        $this->actingAs($staff)->get('/students')->assertRedirect('/dashboard');
        $this->actingAs($staff)->get('/r/books')->assertOk();
    }

    public function test_employee_form_can_create_panel_login(): void
    {
        $admin = $this->admin();

        // Mimic multipart FormData checkbox values ("true") that used to fail Laravel's boolean rule.
        $this->actingAs($admin)->post('/r/employees', [
            'name' => 'Karim Teacher',
            'designation' => 'Assistant Teacher',
            'department' => 'Bangla',
            'zk_user_id' => '',
            'phone' => '01711112222',
            'email' => 'karim.teacher@example.com',
            'joined_on' => '2024-01-01',
            'basic_salary' => 20000,
            'status' => 'active',
            'address' => '',
            'web_group' => 'teacher',
            'web_position' => 1,
            'qualification' => '',
            'bio' => '',
            'create_login' => 'true',
            'login_username' => 'karim',
            'login_role' => 'teacher',
            'login_password' => 'Secret-pass-123',
            'login_password_confirmation' => 'Secret-pass-123',
        ])->assertSessionHasNoErrors();

        $employee = Employee::query()->where('email', 'karim.teacher@example.com')->first();
        $this->assertNotNull($employee);
        $this->assertNotNull($employee->user_id);

        $user = User::query()->find($employee->user_id);
        $this->assertSame('teacher', $user->role);
        $this->assertSame('karim', $user->username);
        $this->assertTrue(Hash::check('Secret-pass-123', $user->password));
        $this->assertSame('Secret-pass-123', $user->portal_password);

        auth()->logout();
        $this->post('/admin', ['email' => 'karim', 'password' => 'Secret-pass-123'])
            ->assertRedirect('/dashboard');
        auth()->logout();
        $this->post('/admin', ['email' => 'karim.teacher@example.com', 'password' => 'Secret-pass-123'])
            ->assertRedirect('/dashboard');
    }

    public function test_portal_login_sees_published_results(): void
    {
        $student = $this->student();
        $user = User::factory()->student()->create();
        $student->update(['user_id' => $user->id]);

        $exam = Exam::create([
            'name' => 'Annual',
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->six->id,
            'full_marks' => 100,
            'pass_marks' => 33,
            'is_published' => true,
        ]);

        $this->actingAs($this->admin())->post('/marks', [
            'exam_id' => $exam->id,
            'subject_id' => $this->bangla->id,
            'rows' => [['student_id' => $student->id, 'marks' => 70, 'is_absent' => false]],
        ]);

        $this->actingAs($user)->get('/dashboard')->assertRedirect('/portal');
        $this->actingAs($user)->get('/portal')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Portal/Home')->where('results.0.gpa', 4));
    }

    public function test_missing_modules_admission_exam_dues_backup_and_roles(): void
    {
        $admin = $this->admin();

        $this->post('/apply', [
            'name' => 'Tania',
            'gender' => 'female',
            'date_of_birth' => '2015-01-02',
            'father_name' => 'Jamal',
            'father_phone' => '01911111111',
            'school_class_id' => $this->six->id,
        ])->assertRedirect();

        $application = AdmissionApplication::first();
        $this->assertNotNull($application->exam_roll);
        $this->assertNotNull($application->temp_user_id);
        $this->assertDatabaseHas('users', ['id' => $application->temp_user_id, 'role' => 'temp_student']);

        $this->actingAs($admin)->post("/admissions/{$application->id}/list", ['list_status' => 'selected'])
            ->assertSessionHasNoErrors();
        $this->assertSame('selected', $application->fresh()->list_status);

        $this->actingAs($admin)->post("/admissions/{$application->id}/pay", [
            'amount' => 100,
            'method' => 'bkash',
            'paid_on' => '2026-10-11',
        ])->assertSessionHasNoErrors();
        $this->assertSame(100.0, (float) $application->fresh()->fee_paid);
        $this->assertDatabaseHas('sms_logs', ['type' => 'fee']);

        $this->actingAs($admin)->post('/academics/group', ['name' => 'Science', 'position' => 1])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('academic_groups', ['name' => 'Science']);

        $student = $this->student();
        $exam = Exam::create([
            'name' => 'Model',
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->six->id,
            'full_marks' => 100,
            'pass_marks' => 33,
            'is_published' => true,
            'is_public' => true,
        ]);

        $this->actingAs($admin)->post('/marks', [
            'exam_id' => $exam->id,
            'subject_id' => $this->bangla->id,
            'rows' => [['student_id' => $student->id, 'cq' => 40, 'mcq' => 30, 'practical' => 10, 'is_absent' => false]],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('exam_marks', ['student_id' => $student->id, 'marks' => 80]);

        $this->get('/results/public?exam_id='.$exam->id.'&uid='.$student->student_uid)
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Site/PublicResult', false)->where('sheet.total', 80));

        $exam->update(['is_published' => false]);
        $this->get('/results/public?exam_id='.$exam->id.'&uid='.$student->student_uid)
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('sheet', null));
        $this->actingAs($admin)->get("/results/{$exam->id}/{$student->id}")->assertNotFound();
        $exam->update(['is_published' => true]);

        $this->actingAs($admin)->get("/results/{$exam->id}/merit")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Print/Merit')->where('rows.0.rank', 1));

        $head = FeeHead::create(['name' => 'Exam', 'amount' => 200, 'frequency' => 'one_time']);
        $this->actingAs($admin)->post('/fees', [
            'student_id' => $student->id,
            'fee_head_id' => $head->id,
        ]);
        $invoice = Invoice::latest('id')->first();

        $this->actingAs($admin)->get('/dues')->assertOk()->assertInertia(fn ($page) => $page->component('Admin/Dues/Index'));
        $this->actingAs($admin)->post('/dues/sms', ['invoice_ids' => [$invoice->id]])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('sms_logs', ['type' => 'due']);

        $this->actingAs($admin)->post('/leaves/students', [
            'student_id' => $student->id,
            'type' => 'sick',
            'from_date' => '2026-10-12',
            'to_date' => '2026-10-13',
            'reason' => 'Sick',
            'details' => 'High fever, doctor advised rest.',
        ])->assertSessionHasNoErrors();

        $leave = \App\Models\StudentLeave::first();
        $this->actingAs($admin)->post("/leaves/students/{$leave->id}/decide", ['status' => 'approved'])->assertSessionHasNoErrors();
        $this->assertSame('approved', $leave->fresh()->status);

        $this->actingAs($admin)->post('/tools/id-roll', [
            'kind' => 'roll',
            'mode' => 'class',
            'school_class_id' => $this->six->id,
            'start' => 21,
        ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('print_url', '/print/id-cards?class_id='.$this->six->id);
        $this->assertSame(21, $student->fresh()->roll_no);

        $other = $this->student(['name' => 'Uid Clash', 'roll_no' => 99]);
        $taken = $other->student_uid;
        $startNum = (int) substr($taken, 2);
        $this->actingAs($admin)->post('/tools/id-roll', [
            'kind' => 'uid',
            'mode' => 'one',
            'student_id' => $student->id,
            'start' => $startNum,
        ])->assertSessionHasNoErrors();
        $this->assertNotSame($taken, $student->fresh()->student_uid);
        $this->assertSame($taken, $other->fresh()->student_uid);

        $this->actingAs($admin)->post('/roles', [
            'name' => 'Librarian',
            'slug' => 'librarian',
            'permissions' => ['sms', 'print'],
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('custom_roles', ['slug' => 'librarian']);

        $this->actingAs($admin)->post('/r/holidays', [
            'title' => 'Victory Day',
            'date' => '2026-12-16',
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->post('/backup')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('backups', []);

        $this->actingAs($admin)->get('/teacher')->assertOk()->assertInertia(fn ($page) => $page->component('Teacher/Home'));
        $this->actingAs($admin)->get('/print/seat-plan/'.$exam->id)->assertOk();
    }

    public function test_screenshot_office_modules(): void
    {
        $admin = $this->admin();
        $student = $this->student();

        $this->actingAs($admin)->get('/results/control')->assertOk()->assertInertia(fn ($p) => $p->component('Admin/Hub'));
        $this->actingAs($admin)->get('/control')->assertOk();
        $this->actingAs($admin)->get('/points')->assertOk()->assertInertia(fn ($p) => $p->component('Admin/Points/Index'));
        $this->actingAs($admin)->put('/points', ['pass_gpa' => 2, 'show_failed_as_zero' => true])->assertSessionHasNoErrors();
        $this->actingAs($admin)->get('/registration')->assertOk();
        $this->actingAs($admin)->get('/admissions/temp')->assertOk();
        $this->actingAs($admin)->get('/cards')->assertOk();
        $this->actingAs($admin)->get('/seat-plan')->assertOk();
        $this->actingAs($admin)->post('/cards/validity', [
            'school_class_id' => $this->six->id,
            'card_expires_on' => '2027-12-31',
        ])->assertSessionHasNoErrors();
        $this->assertSame('2027-12-31', $student->fresh()->card_expires_on?->toDateString());

        $this->actingAs($admin)->post('/r/question-papers', [
            'title' => 'Bangla CQ',
            'full_marks' => 70,
            'body' => '1. Write an essay.',
            'is_published' => true,
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->post('/r/notification-notes', [
            'title' => 'Holiday',
            'body' => 'School closed tomorrow.',
            'audience' => 'all',
            'is_active' => true,
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->post('/push', [
            'title' => 'Holiday',
            'body' => 'School closed tomorrow.',
            'audience' => 'staff',
        ])->assertSessionHasNoErrors();

        $this->post('/visit', [
            'name' => 'Karim',
            'phone' => '01711111111',
            'purpose' => 'Fee enquiry',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('visitors', ['name' => 'Karim']);

        $this->actingAs($admin)->post('/r/setup-entries', [
            'group_name' => 'House',
            'name' => 'Red',
            'value' => 'East',
            'position' => 1,
        ])->assertSessionHasNoErrors();
    }

    public function test_document_templates_can_be_created_and_printed(): void
    {
        $admin = $this->admin();
        $student = $this->student();

        $this->actingAs($admin)->post('/documents', [
            'kind' => 'testimonial',
            'name' => 'Gold testimonial',
            'title' => 'Testimonial',
            'body' => 'This certifies {name} of {class}.',
            'accent' => '#b45309',
            'footer' => 'Principal',
            'show_photo' => true,
            'show_qr' => true,
            'is_default' => true,
        ])->assertRedirect('/documents');

        $this->assertDatabaseHas('document_templates', ['name' => 'Gold testimonial']);

        $id = \App\Models\DocumentTemplate::where('name', 'Gold testimonial')->value('id');

        $this->actingAs($admin)->get("/documents/print?template_id={$id}&student_id={$student->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Print/Document')
                ->where('rows.0.fields.name', 'Rafi Ahmed')
                ->where('rows.0.body', 'This certifies Rafi Ahmed of Six.')
                ->where('template.background_url', null)
                ->has('rows.0.wish_text')
                ->has('rows.0.sign_left')
                ->has('rows.0.fields.village'));
    }

    public function test_document_template_background_can_be_uploaded(): void
    {
        Storage::fake('documents');
        $admin = $this->admin();
        $file = UploadedFile::fake()->image('paper.jpg', 1200, 850);

        $this->actingAs($admin)->post('/documents', [
            'kind' => 'testimonial',
            'name' => 'Paper testimonial',
            'title' => 'Testimonial',
            'body' => 'This certifies {name}.',
            'accent' => '#1e3a5f',
            'background' => $file,
        ])->assertRedirect('/documents')->assertSessionHasNoErrors();

        $template = \App\Models\DocumentTemplate::where('name', 'Paper testimonial')->first();
        $this->assertNotNull($template?->background);
        Storage::disk('documents')->assertExists($template->background);

        $fresh = UploadedFile::fake()->image('new-paper.png', 1400, 990);
        $this->actingAs($admin)->post("/documents/{$template->id}/background", [
            'background' => $fresh,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $template->refresh();
        $this->assertNotNull($template->background);
        Storage::disk('documents')->assertExists($template->background);

        $this->actingAs($admin)->get("/documents/print?template_id={$template->id}&student_id={$this->student()->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Print/Document')
                ->where('template.background_url', fn ($url) => is_string($url) && str_contains($url, (string) $template->background)));
    }

    public function test_testimonial_generate_page_loads(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/print/testimonials')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Print/Testimonials')
                ->has('lookups.students')
                ->has('lookups.exams')
                ->has('lookups.classes'));
    }

    public function test_certificate_batch_for_exam_loads(): void
    {
        $admin = $this->admin();
        $exam = Exam::create([
            'name' => 'First Terminal',
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->six->id,
            'full_marks' => 100,
            'pass_marks' => 33,
            'is_published' => true,
        ]);
        $this->student(['roll_no' => 1]);
        $this->student(['roll_no' => 2, 'name' => 'Nabila']);

        $this->actingAs($admin)->get('/print/certificates-batch?exam_id='.$exam->id.'&kind=character')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Print/Certificate')
                ->where('kind', 'character')
                ->has('school.full_name')
                ->has('students', 2)
                ->has('students.0.name')
                ->has('students.0.qr'));
    }

    public function test_pass_certificate_generate_lists_only_passers(): void
    {
        $admin = $this->admin();
        $pass = $this->student(['roll_no' => 1, 'name' => 'Passer']);
        $fail = $this->student(['roll_no' => 2, 'name' => 'Failer']);
        $exam = Exam::create([
            'name' => 'Pass Cert Exam',
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->six->id,
            'full_marks' => 100,
            'pass_marks' => 33,
            'is_published' => true,
        ]);

        $this->actingAs($admin)->post('/marks', [
            'exam_id' => $exam->id,
            'subject_id' => $this->bangla->id,
            'rows' => [
                ['student_id' => $pass->id, 'marks' => 80, 'is_absent' => false],
                ['student_id' => $fail->id, 'marks' => 20, 'is_absent' => false],
            ],
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->get('/print/pass-certificates?exam_id='.$exam->id)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Print/PassCertificates')
                ->has('passers', 1)
                ->where('passers.0.student_id', $pass->id)
                ->where('passers.0.name', 'Passer')
                ->has('background.url')
                ->where('background.has_custom', false));

        $this->actingAs($admin)->get('/print/certificates-batch?exam_id='.$exam->id.'&kind=certificate&passed_only=1')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Print/Certificate')
                ->where('kind', 'certificate')
                ->where('school.title_bn', 'Certificate')
                ->has('students', 1)
                ->where('students.0.name', 'Passer')
                ->where('students.0.result_status', 'passed'));

        $this->actingAs($admin)->get('/print/certificates/'.$fail->id.'?kind=certificate&exam_id='.$exam->id.'&require_pass=1')
            ->assertNotFound();
    }

    public function test_marksheet_generate_page_loads(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/print/marksheets')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Print/Marksheets')
                ->has('lookups.students')
                ->has('lookups.exams')
                ->has('lookups.classes'));
    }

    public function test_character_certificate_matches_testimonial_layout(): void
    {
        $admin = $this->admin();
        $one = $this->student([
            'name' => 'Rafi Ahmed',
            'father_name' => 'Karim Ahmed',
            'mother_name' => 'Salma Begum',
            'roll_no' => 1,
        ]);

        $this->actingAs($admin)->get('/print/certificates/'.$one->id.'?kind=character')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Print/Certificate')
                ->where('kind', 'character')
                ->has('school.full_name')
                ->has('school.address_line')
                ->where('school.board', 'রাজশাহী শিক্ষা বোর্ড')
                ->where('student.name', 'Rafi Ahmed')
                ->where('student.father_name', 'Karim Ahmed')
                ->where('student.mother_name', 'Salma Begum')
                ->has('student.exam_name')
                ->has('student.course_name')
                ->has('student.qr')
                ->has('student.barcode')
                ->has('school.logo')
                ->has('school.signature')
                ->has('school.principal_title')
                ->has('school.verifier_label'));
    }

    public function test_character_certificate_accepts_manual_overrides(): void
    {
        $admin = $this->admin();
        $one = $this->student([
            'name' => 'Rafi Ahmed',
            'village' => 'Old Village',
            'roll_no' => 1,
        ]);

        $query = http_build_query([
            'kind' => 'character',
            'village' => 'Housing Estate',
            'board' => 'Dhaka Education Board',
            'registration_no' => '1234567890',
            'reg_year' => '2024',
            'year' => '2025',
            'gpa' => '5.00',
            'grade' => 'A+',
        ]);

        $this->actingAs($admin)->get('/print/certificates/'.$one->id.'?'.$query)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Print/Certificate')
                ->where('kind', 'character')
                ->where('student.village', 'Housing Estate')
                ->where('school.board_en', 'Dhaka Education Board')
                ->where('student.registration_no', '1234567890')
                ->where('student.reg_year', '2024')
                ->where('student.year', '2025')
                ->where('student.gpa', '5.00')
                ->where('student.letter_grade', 'A+'));
    }

    public function test_id_cards_print_front_and_back_design(): void
    {
        $admin = $this->admin();
        $one = $this->student([
            'name' => 'Rafi Ahmed',
            'roll_no' => 1,
            'blood_group' => 'O+',
            'father_name' => 'Karim Ahmed',
            'father_phone' => '01700000000',
        ]);

        $this->actingAs($admin)->get('/print/id-cards?student_id='.$one->id)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Print/IdCards')
                ->has('school.full_name')
                ->has('school.tagline')
                ->has('students', 1)
                ->where('students.0.name', 'Rafi Ahmed')
                ->where('students.0.father_name', 'Karim Ahmed')
                ->where('students.0.father_phone', '01700000000')
                ->where('students.0.blood_group', 'O+')
                ->where('students.0.barcode', fn ($svg) => is_string($svg) && str_contains($svg, '<svg'))
                ->where('students.0.qr', fn ($svg) => is_string($svg)
                    && str_contains($svg, '<svg')
                    && str_contains($svg, 'preserveAspectRatio')));

        $this->actingAs($admin)->get('/print/teacher-cards')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Print/TeacherCards')
                ->has('school.full_name')
                ->has('school.tagline')
                ->has('staff'));

        $this->get('/id/'.$one->student_uid)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Site/IdScan', false)
                ->where('student.uid', $one->student_uid));
    }

    public function test_admit_cards_can_print_class_or_selected_students(): void
    {
        $admin = $this->admin();
        $one = $this->student();
        $two = $this->student(['name' => 'Nabila', 'roll_no' => 2, 'gender' => 'female']);
        $exam = Exam::create([
            'name' => 'প্রথম সাময়িক পরীক্ষা',
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->six->id,
            'full_marks' => 100,
            'pass_marks' => 33,
        ]);

        $this->actingAs($admin)->get('/admit-cards?exam_id='.$exam->id.'&class_id='.$this->six->id)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/AdmitCards/Index')
                ->has('students', 2));

        $this->actingAs($admin)->get('/print/admit-cards/'.$exam->id.'?class_id='.$this->six->id)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Print/AdmitCards')
                ->where('exam.type', 'first')
                ->has('students', 2)
                ->where('students.0.father', 'Karim')
                ->has('school.name')
                ->where('students.0.qr', fn ($svg) => is_string($svg)
                    && str_contains($svg, '<svg')
                    && str_contains($svg, 'viewBox')
                    && str_contains($svg, '<path')
                    && str_contains($svg, 'preserveAspectRatio')
                    && ! str_contains($svg, '<text'))
                ->where('students.0.barcode', fn ($svg) => is_string($svg)
                    && str_contains($svg, '<svg')
                    && str_contains($svg, 'preserveAspectRatio')));

        $this->actingAs($admin)->get('/print/admit-cards/'.$exam->id.'?class_id='.$this->six->id.'&ids='.$two->id)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Print/AdmitCards')
                ->has('students', 1)
                ->where('students.0.name', 'Nabila'));

        $this->get('/admit/'.$exam->id.'/'.$one->student_uid)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Site/AdmitScan', false)
                ->where('student.uid', $one->student_uid)
                ->where('exam.name', 'প্রথম সাময়িক পরীক্ষা'));

        $this->assertSame($one->id, Student::where('name', 'Rafi Ahmed')->value('id'));
    }

    public function test_admit_card_print_replaces_school1_html_tags(): void
    {
        $admin = $this->admin();
        $student = $this->student();
        $exam = Exam::create([
            'name' => 'Half Yearly',
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->six->id,
            'full_marks' => 100,
            'pass_marks' => 33,
        ]);
        ExamRoutine::create([
            'exam_id' => $exam->id,
            'subject_id' => $this->bangla->id,
            'exam_date' => '2026-06-10',
            'starts_at' => '10:00',
            'ends_at' => '12:00',
            'room' => 'Hall-1',
        ]);

        $this->actingAs($admin)->post('/documents', [
            'kind' => 'admit_card',
            'name' => 'School1 admit',
            'title' => 'Admit Card',
            'body' => '<div>{name} {exam_name} {subject_list_table}</div>',
            'accent' => '#1e3a5f',
            'page_layout' => 'custom',
            'layout_width' => 210,
            'layout_height' => 148,
        ])->assertRedirect('/documents');

        $id = \App\Models\DocumentTemplate::where('name', 'School1 admit')->value('id');

        $this->actingAs($admin)->get("/documents/print?template_id={$id}&student_id={$student->id}&exam_id={$exam->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Print/Document')
                ->where('template.layout_width', 210)
                ->where('template.layout_height', 148)
                ->where('rows.0.body', fn ($body) => is_string($body)
                    && str_contains($body, 'Rafi Ahmed')
                    && str_contains($body, 'Half Yearly')
                    && str_contains($body, 'Bangla')
                    && str_contains($body, 'Hall-1')
                    && str_contains($body, 'subject-table')));
    }
}
