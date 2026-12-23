<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\AdmissionApplication;
use App\Models\Attendance;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_the_school_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertInertia(fn ($page) => $page
            ->component('Admin/Dashboard')
            ->has('stats', 8)
            ->has('attendanceChart.labels', 14)
            ->has('feesChart.labels', 6)
            ->has('studentsByClass')
            ->has('gender', 3)
            ->has('feeStatus', 3)
            ->has('modules')
            ->has('actions')
            ->has('recentAdmissions')
            ->has('recentPayments')
            ->has('recentNotices')
            ->where('session', null)
            ->where('stats.0.key', 'students')
            ->where('stats.0.value', 0));
    }

    public function test_dashboard_counts_students_fees_and_admissions(): void
    {
        $admin = User::factory()->admin()->create();
        $session = AcademicSession::create(['name' => '2026', 'is_current' => true]);
        $six = SchoolClass::create(['name' => 'Six', 'position' => 6]);
        $section = Section::create(['school_class_id' => $six->id, 'name' => 'A']);

        $student = Student::create([
            'name' => 'Rafi Ahmed',
            'gender' => 'male',
            'date_of_birth' => '2014-05-10',
            'father_name' => 'Karim',
            'father_phone' => '01711111111',
            'emergency_name' => 'Karim',
            'emergency_phone' => '01711111111',
            'academic_session_id' => $session->id,
            'school_class_id' => $six->id,
            'section_id' => $section->id,
            'roll_no' => 1,
            'status' => 'active',
        ]);

        Student::create([
            'name' => 'Nila Akter',
            'gender' => 'female',
            'date_of_birth' => '2015-01-02',
            'father_name' => 'Hasan',
            'father_phone' => '01811111111',
            'emergency_name' => 'Hasan',
            'emergency_phone' => '01811111111',
            'academic_session_id' => $session->id,
            'school_class_id' => $six->id,
            'section_id' => $section->id,
            'roll_no' => 2,
            'status' => 'active',
        ]);

        Attendance::create(['student_id' => $student->id, 'date' => now()->toDateString(), 'status' => 'present']);

        $invoice = Invoice::create([
            'invoice_no' => 'INV-1',
            'student_id' => $student->id,
            'title' => 'Tuition',
            'amount' => 1000,
            'discount' => 0,
            'paid' => 400,
            'status' => 'partial',
        ]);

        Payment::create([
            'receipt_no' => 'R-1',
            'invoice_id' => $invoice->id,
            'amount' => 400,
            'method' => 'cash',
            'paid_on' => now()->toDateString(),
        ]);

        AdmissionApplication::create([
            'ref_no' => 'ADM-1',
            'name' => 'Tania',
            'gender' => 'female',
            'date_of_birth' => '2016-03-04',
            'father_name' => 'Jamal',
            'father_phone' => '01911111111',
            'school_class_id' => $six->id,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertInertia(fn ($page) => $page
            ->where('session', '2026')
            ->where('stats.0.value', 2)
            ->where('stats.2.value', 100)
            ->where('stats.3.value', 400)
            ->where('stats.4.value', 600)
            ->where('stats.5.value', 1)
            ->where('studentsByClass.0.label', 'Six')
            ->where('studentsByClass.0.value', 2)
            ->where('gender.0.value', 1)
            ->where('gender.1.value', 1)
            ->where('feeStatus.1.value', 1)
            ->where('recentAdmissions.0.name', 'Tania')
            ->where('recentPayments.0.amount', 400));
    }

    public function test_teachers_do_not_see_accounts_or_hr_modules(): void
    {
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)->get('/dashboard')->assertOk()->assertInertia(fn ($page) => $page
            ->has('modules')
            ->where('modules', fn ($modules) => collect($modules)->pluck('name')->contains('Exams')
                && ! collect($modules)->pluck('name')->contains('Fees')
                && ! collect($modules)->pluck('name')->contains('Employees')));
    }
}
