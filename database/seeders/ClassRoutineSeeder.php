<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Routine;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use Illuminate\Database\Seeder;

class ClassRoutineSeeder extends Seeder
{
    public function run(): void
    {
        $slots = [
            ['09:00:00', '09:40:00'],
            ['09:45:00', '10:25:00'],
            ['10:30:00', '11:10:00'],
            ['11:30:00', '12:10:00'],
            ['12:15:00', '12:55:00'],
        ];
        $weekDays = [6, 0, 1, 2, 3, 4]; // Sat–Thu
        $teachers = Employee::query()
            ->where('status', 'active')
            ->orderBy('id')
            ->pluck('id')
            ->values();

        foreach (SchoolClass::query()->orderBy('position')->get(['id', 'name']) as $class) {
            if (Routine::query()->where('school_class_id', $class->id)->exists()) {
                continue;
            }

            $subjects = Subject::query()
                ->where(fn ($q) => $q->where('school_class_id', $class->id)->orWhereNull('school_class_id'))
                ->orderBy('id')
                ->pluck('id')
                ->values();

            if ($subjects->isEmpty()) {
                continue;
            }

            $sectionId = Section::query()
                ->where('school_class_id', $class->id)
                ->orderBy('id')
                ->value('id');

            $n = 0;
            foreach ($weekDays as $day) {
                foreach ($slots as $si => [$start, $end]) {
                    Routine::query()->create([
                        'school_class_id' => $class->id,
                        'section_id' => $sectionId,
                        'subject_id' => $subjects[$n % $subjects->count()],
                        'employee_id' => $teachers->isNotEmpty() ? $teachers[$n % $teachers->count()] : null,
                        'day' => $day,
                        'starts_at' => $start,
                        'ends_at' => $end,
                        'room' => 'R-'.(101 + ($class->id % 10) + $si),
                    ]);
                    $n++;
                }
            }
        }
    }
}
