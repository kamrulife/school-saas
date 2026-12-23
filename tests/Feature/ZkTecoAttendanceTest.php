<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Attendance;
use App\Models\DeviceAttendance;
use App\Models\Employee;
use App\Models\SchoolClass;
use App\Models\StaffAttendance;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ZkTecoAttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_punch_clocks_in_and_marks_student_present(): void
    {
        $session = AcademicSession::create(['name' => '2026', 'is_current' => true]);
        $class = SchoolClass::create(['name' => 'Six', 'position' => 6]);
        $student = Student::create([
            'name' => 'Rafi',
            'gender' => 'male',
            'date_of_birth' => '2014-01-01',
            'emergency_phone' => '01700000000',
            'academic_session_id' => $session->id,
            'school_class_id' => $class->id,
            'status' => 'active',
            'zk_user_id' => '1001',
        ]);

        $this->post('/api/zkteco/iclock/cdata', [
            'SN' => 'ABC123',
            'pin' => '1001',
            'time' => '2026-10-17 08:05:00',
        ])->assertOk()->assertSee('OK');

        $this->assertDatabaseHas('device_attendances', [
            'user_id' => '1001',
            'device_sn' => 'ABC123',
            'date' => '2026-10-17',
            'student_id' => $student->id,
            'status' => 'Present',
        ]);

        $row = DeviceAttendance::first();
        $this->assertNotNull($row->clock_in);
        $this->assertNull($row->clock_out);

        $this->assertDatabaseHas('attendances', [
            'student_id' => $student->id,
            'date' => '2026-10-17',
            'status' => 'present',
            'source' => 'device',
        ]);
    }

    public function test_second_punch_sets_clock_out_and_staff_out_time(): void
    {
        $employee = Employee::create([
            'name' => 'Teacher One',
            'designation' => 'Teacher',
            'basic_salary' => 10000,
            'status' => 'active',
            'zk_user_id' => '2002',
        ]);

        $this->post('/api/zkteco/iclock/cdata', [
            'SN' => 'DEV1',
            'pin' => '2002',
            'time' => '2026-10-17 09:00:00',
        ])->assertOk();

        $this->post('/api/zkteco/iclock/cdata', [
            'SN' => 'DEV1',
            'pin' => '2002',
            'time' => '2026-10-17 16:30:00',
        ])->assertOk();

        $row = DeviceAttendance::where('user_id', '2002')->first();
        $this->assertSame('2026-10-17 09:00:00', $row->clock_in->format('Y-m-d H:i:s'));
        $this->assertSame('2026-10-17 16:30:00', $row->clock_out->format('Y-m-d H:i:s'));

        $staff = StaffAttendance::where('employee_id', $employee->id)->first();
        $this->assertSame('present', $staff->status);
        $this->assertSame('09:00:00', $staff->in_time);
        $this->assertSame('16:30:00', $staff->out_time);
    }

    public function test_missing_payload_returns_failed(): void
    {
        $this->post('/api/zkteco/iclock/cdata', [])
            ->assertStatus(400)
            ->assertSee('FAILED');
    }

    public function test_attlog_body_is_accepted(): void
    {
        Employee::create([
            'name' => 'Clerk',
            'designation' => 'Clerk',
            'basic_salary' => 5000,
            'status' => 'active',
            'zk_user_id' => '7',
        ]);

        $this->call(
            'POST',
            '/api/zkteco/iclock/cdata?SN=ZX998',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'text/plain'],
            "7\t2026-10-17 10:15:00\t0\t1\t0\t0\t0\t0\t0\t0\n"
        )->assertOk()->assertSee('OK');

        $this->assertDatabaseHas('device_attendances', [
            'user_id' => '7',
            'device_sn' => 'ZX998',
            'date' => '2026-10-17',
        ]);
    }
}
