<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\TeacherSubject;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Ensures common subjects exist per class and assigns sample class teachers.
 */
class ClassTeacherAssignSeeder extends Seeder
{
    public function run(): void
    {
        $this->ensureCommonSubjectsPerClass();
        $teachers = $this->ensureTeacherLogins();
        $this->assignTeachers($teachers);
    }

    private function ensureCommonSubjectsPerClass(): void
    {
        $commons = [
            ['Bangla', 'BAN'],
            ['English', 'ENG'],
            ['Mathematics', 'MATH'],
            ['Religion', 'REL'],
            ['Physical Education', 'PE'],
            ['Arts and Crafts', 'ART'],
        ];

        foreach (SchoolClass::query()->orderBy('position')->get(['id', 'name']) as $class) {
            foreach ($commons as [$name, $code]) {
                Subject::firstOrCreate(
                    ['name' => $name, 'school_class_id' => $class->id],
                    ['code' => $code],
                );
            }
        }
    }

    /** @return list<Employee> */
    private function ensureTeacherLogins(): array
    {
        $teachers = Employee::query()
            ->where('status', 'active')
            ->where('web_group', 'teacher')
            ->orderBy('id')
            ->get();

        foreach ($teachers as $employee) {
            if ($employee->user_id) {
                continue;
            }

            $email = strtolower(trim((string) $employee->email));
            if ($email === '') {
                $email = 'teacher'.$employee->id.'@school.local';
                $employee->email = $email;
            }

            $base = Str::before($email, '@') ?: ('teacher'.$employee->id);
            $username = strtolower(preg_replace('/[^a-z0-9._-]/i', '', $base) ?? '') ?: ('teacher'.$employee->id);
            $n = 1;
            $try = $username;
            while (User::query()->where('username', $try)->exists()) {
                $try = $username.'-'.(++$n);
            }

            $password = 'Teacher@'.$employee->id;
            $user = User::query()->create([
                'name' => $employee->name,
                'email' => $email,
                'username' => $try,
                'password' => $password,
                'portal_password' => $password,
                'role' => User::ROLE_TEACHER,
            ]);

            $employee->user_id = $user->id;
            $employee->save();
        }

        return $teachers->fresh()->all();
    }

    /** @param  list<Employee>  $teachers */
    private function assignTeachers(array $teachers): void
    {
        if ($teachers === []) {
            return;
        }

        $classNames = ['Class 6', 'Class 7', 'Class 8', 'Class 9', 'Class 10'];
        $subjectNames = ['Bangla', 'English', 'Mathematics', 'Religion', 'Science', 'ICT', 'Physical Education'];

        foreach ($classNames as $className) {
            $class = SchoolClass::query()->where('name', $className)->first();
            if (! $class) {
                continue;
            }

            foreach ($subjectNames as $i => $subjectName) {
                $subject = Subject::query()
                    ->where('name', $subjectName)
                    ->where(fn ($q) => $q->where('school_class_id', $class->id)->orWhereNull('school_class_id'))
                    ->orderByRaw('school_class_id is null')
                    ->first();

                if (! $subject) {
                    continue;
                }

                $employee = $teachers[$i % count($teachers)];

                TeacherSubject::query()->updateOrCreate(
                    [
                        'employee_id' => $employee->id,
                        'subject_id' => $subject->id,
                        'school_class_id' => $class->id,
                    ],
                    [
                        'user_id' => $employee->user_id,
                    ],
                );
            }
        }
    }
}
