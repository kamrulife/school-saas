<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Student;
use App\Models\User;
use App\Support\Lookups;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class StudentLoginController extends Controller
{
    private const LIMIT = 500;

    public function index(Request $request): Response
    {
        $filters = $this->filters($request);

        return Inertia::render('Admin/Students/Logins', [
            'filters' => $filters,
            'rows' => $this->rows($filters),
            'lookups' => Lookups::many(['classes', 'sections']),
        ]);
    }

    public function print(Request $request): Response
    {
        $filters = $this->filters($request);

        return Inertia::render('Print/StudentLogins', [
            'kind' => $request->input('kind') === 'parent' ? 'parent' : 'student',
            'rows' => $this->rows($filters),
            'loginUrl' => route('portal.login'),
        ]);
    }

    public function generate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kind' => ['required', 'in:student,parent'],
            'mode' => ['required', 'in:missing,reset'],
            'ids' => ['required', 'array', 'min:1', 'max:'.self::LIMIT],
            'ids.*' => ['integer', 'exists:students,id'],
        ]);

        $column = $data['kind'] === 'student' ? 'user_id' : 'parent_user_id';
        $created = 0;
        $reset = 0;

        $students = Student::with(['user', 'parentUser'])->whereIn('id', $data['ids'])->get();

        DB::transaction(function () use ($students, $data, $column, &$created, &$reset) {
            foreach ($students as $student) {
                $user = $data['kind'] === 'student' ? $student->user : $student->parentUser;
                $password = (string) random_int(100000, 999999);

                if (! $user) {
                    $user = User::create([
                        'name' => $data['kind'] === 'student'
                            ? $student->name
                            : ($student->father_name ?: $student->guardian_name ?: $student->name.' Guardian'),
                        'email' => self::placeholderEmail($student, $data['kind']),
                        'username' => self::freeUsername($student, $data['kind']),
                        'password' => $password,
                        'portal_password' => $password,
                        'role' => $data['kind'],
                    ]);
                    $student->update([$column => $user->id]);
                    $created++;

                    continue;
                }

                if ($data['mode'] === 'reset') {
                    $user->forceFill([
                        'username' => $user->username ?: self::freeUsername($student, $data['kind']),
                        'password' => $password,
                        'portal_password' => $password,
                    ])->save();
                    $reset++;
                } elseif (! $user->username) {
                    $user->forceFill(['username' => self::freeUsername($student, $data['kind'])])->save();
                }
            }
        });

        Activity::record($request->user()->id, 'portal.bulk', "Student logins: {$created} created, {$reset} reset ({$data['kind']})");

        return back()->with('success', "{$created} login(s) created, {$reset} password(s) reset.");
    }

    /** Student ID for students, "P" + student ID for parents; falls back to a numbered variant if taken. */
    public static function freeUsername(Student $student, string $kind): string
    {
        $base = ($kind === 'parent' ? 'P' : '').($student->student_uid ?: $student->id);
        $username = $base;
        $n = 1;

        while (User::where('username', $username)->exists()) {
            $username = $base.'-'.(++$n);
        }

        return $username;
    }

    private static function placeholderEmail(Student $student, string $kind): string
    {
        $base = ($kind === 'parent' ? 'p' : 's').($student->student_uid ?: $student->id);
        $email = "{$base}@portal.local";
        $n = 1;

        while (User::where('email', $email)->exists()) {
            $email = $base.'-'.(++$n).'@portal.local';
        }

        return $email;
    }

    private function filters(Request $request): array
    {
        return [
            'school_class_id' => $request->integer('school_class_id') ?: null,
            'section_id' => $request->integer('section_id') ?: null,
            'q' => trim((string) $request->input('q', '')),
            'ids' => array_values(array_filter(array_map('intval', (array) $request->input('ids', [])))),
        ];
    }

    private function rows(array $filters): array
    {
        return Student::query()
            ->with(['schoolClass:id,name', 'section:id,name', 'user', 'parentUser'])
            ->when($filters['school_class_id'], fn (Builder $q, $id) => $q->where('school_class_id', $id))
            ->when($filters['section_id'], fn (Builder $q, $id) => $q->where('section_id', $id))
            ->when($filters['ids'], fn (Builder $q, $ids) => $q->whereIn('id', $ids))
            ->when($filters['q'], fn (Builder $q, $term) => $q->where(fn (Builder $w) => $w
                ->where('name', 'like', "%{$term}%")
                ->orWhere('student_uid', 'like', "%{$term}%")
                ->orWhere('roll_no', $term)))
            ->orderBy('school_class_id')->orderBy('section_id')->orderBy('roll_no')->orderBy('id')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (Student $s) => [
                'id' => $s->id,
                'uid' => $s->student_uid,
                'name' => $s->name,
                'roll_no' => $s->roll_no,
                'class_name' => $s->schoolClass?->name,
                'section_name' => $s->section?->name,
                'photo_url' => $s->photoUrl(),
                'student' => $this->credential($s->user),
                'parent' => $this->credential($s->parentUser),
            ])
            ->all();
    }

    private function credential(?User $user): ?array
    {
        if (! $user) {
            return null;
        }

        try {
            $password = $user->portal_password;
        } catch (DecryptException) {
            $password = null;
        }

        return [
            'username' => $user->username ?: $user->email,
            'email' => str_ends_with($user->email, '@portal.local') ? null : $user->email,
            'password' => $password,
        ];
    }
}
