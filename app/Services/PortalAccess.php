<?php

namespace App\Services;

use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Collection;

class PortalAccess
{
    /** Students this portal login may see (own record, or a parent's children). */
    public function studentsFor(User $user): Collection
    {
        if ($user->role === User::ROLE_STUDENT) {
            return Student::with(['academicSession', 'schoolClass', 'section', 'shift', 'group'])
                ->where('user_id', $user->id)
                ->get();
        }

        if ($user->role === User::ROLE_PARENT) {
            return Student::with(['academicSession', 'schoolClass', 'section', 'shift', 'group'])
                ->where('parent_user_id', $user->id)
                ->orderBy('name')
                ->get();
        }

        return collect();
    }

    public function student(User $user, int $id): Student
    {
        $student = $this->studentsFor($user)->firstWhere('id', $id);

        abort_unless($student, 403);

        return $student;
    }
}
