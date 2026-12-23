<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Student;
use Carbon\CarbonPeriod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Demo attendance for the last 30 school days (Fridays off), including today. Existing rows are kept. */
class AttendanceSeeder extends Seeder
{
    public function run(): void
    {
        $days = collect(CarbonPeriod::create(now()->subDays(30), now()))
            ->reject(fn ($d) => $d->isFriday() && ! $d->isToday())
            ->map->toDateString();

        $students = Student::where('status', 'active')->pluck('id');
        $employees = Employee::where('status', 'active')->pluck('id');
        $stamp = now();

        foreach ($days as $date) {
            $rows = $students->map(fn ($id) => [
                'student_id' => $id,
                'date' => $date,
                'status' => $status = $this->status([84, 8, 5, 3]),
                'in_time' => $this->inTime($status),
                'source' => 'manual',
                'created_at' => $stamp,
                'updated_at' => $stamp,
            ]);
            foreach ($rows->chunk(500) as $chunk) {
                DB::table('attendances')->insertOrIgnore($chunk->values()->all());
            }

            DB::table('staff_attendances')->insertOrIgnore($employees->map(fn ($id) => [
                'employee_id' => $id,
                'date' => $date,
                'status' => $status = $this->status([88, 4, 3, 5]),
                'in_time' => $this->inTime($status),
                'out_time' => in_array($status, ['present', 'late'], true) ? '16:00:00' : null,
                'created_at' => $stamp,
                'updated_at' => $stamp,
            ])->all());
        }
    }

    /** Weighted pick of present / absent / late / leave. */
    private function status(array $weights): string
    {
        $roll = random_int(1, array_sum($weights));
        foreach (['present', 'absent', 'late', 'leave'] as $i => $status) {
            if (($roll -= $weights[$i]) <= 0) {
                return $status;
            }
        }

        return 'present';
    }

    private function inTime(string $status): ?string
    {
        return match ($status) {
            'present' => sprintf('09:%02d:00', random_int(0, 25)),
            'late' => sprintf('09:%02d:00', random_int(35, 59)),
            default => null,
        };
    }
}
