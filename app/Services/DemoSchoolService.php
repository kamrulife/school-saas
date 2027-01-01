<?php

namespace App\Services;

use App\Models\DemoSandboxRecord;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DemoSchoolService
{
    public function markAsDemo(array|int $schoolIds): void
    {
        $ids = array_values(array_unique(array_map('intval', (array) $schoolIds)));
        if (empty($ids)) {
            return;
        }

        DB::transaction(function () use ($ids) {
            if (! config('demo.allow_multiple', false)) {
                School::query()
                    ->whereNotIn('id', $ids)
                    ->where('is_demo', true)
                    ->update([
                        'is_demo' => false,
                        'demo_selected_at' => null,
                    ]);
            }

            School::query()
                ->whereIn('id', $ids)
                ->update([
                    'is_demo' => true,
                    'demo_selected_at' => now(),
                ]);
        });
    }

    public function unmarkDemo(array|int $schoolIds): void
    {
        $ids = array_values(array_unique(array_map('intval', (array) $schoolIds)));
        if (empty($ids)) {
            return;
        }

        School::query()
            ->whereIn('id', $ids)
            ->update([
                'is_demo' => false,
                'demo_selected_at' => null,
            ]);
    }

    public function primaryDemoSchool(): ?School
    {
        $query = School::query()->where('is_demo', true);

        if (Schema::hasColumn('schools', 'demo_selected_at')) {
            $query->orderByDesc('demo_selected_at');
        }

        return $query->orderByDesc('id')->first();
    }

    public function loginMetadata(): ?array
    {
        $school = $this->primaryDemoSchool();
        if (! $school) {
            return null;
        }

        $firstClass = SchoolClass::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->orderBy('position')
            ->orderBy('id')
            ->first(['id', 'name', 'position']);

        $firstStudent = null;
        if ($firstClass) {
            $userColumns = array_values(array_filter(
                ['id', 'email', 'username', 'phone'],
                fn (string $col) => $col === 'id' || Schema::hasColumn('users', $col)
            ));

            $studentColumns = array_values(array_filter(
                ['id', 'name', 'roll_no', 'student_uid', 'phone', 'email', 'user_id', 'school_class_id'],
                fn (string $col) => $col === 'id' || Schema::hasColumn('students', $col)
            ));

            $studentQuery = Student::withoutGlobalScopes()
                ->with('user:'.implode(',', $userColumns))
                ->where('school_id', $school->id)
                ->where('school_class_id', $firstClass->id);

            if (Schema::hasColumn('students', 'roll_no')) {
                $studentQuery->orderByRaw('COALESCE(roll_no, 999999) ASC');
            }

            $firstStudent = $studentQuery->orderBy('id')->first($studentColumns);
        }

        return [
            'school' => [
                'id' => $school->id,
                'name' => $school->name,
                'slug' => $school->slug,
                'is_demo' => (bool) $school->is_demo,
                'badge' => 'Demo',
                'demo_selected_at' => $school->demo_selected_at?->toIso8601String(),
            ],
            'student' => $firstStudent ? [
                'id' => $firstStudent->id,
                'name' => $firstStudent->name,
                'roll_no' => $firstStudent->roll_no,
                'student_uid' => $firstStudent->student_uid,
                'class_id' => $firstClass->id,
                'class_name' => $firstClass->name,
                'login_reference' => $firstStudent->user?->email
                    ?: $firstStudent->user?->phone
                    ?: $firstStudent->email
                    ?: $firstStudent->phone
                    ?: $firstStudent->student_uid,
            ] : null,
        ];
    }

    public function trackSandboxRecord(string $demoSessionId, int $schoolId, string $tableName, int $recordId): DemoSandboxRecord
    {
        return DemoSandboxRecord::query()->create([
            'demo_session_id' => $demoSessionId,
            'school_id' => $schoolId,
            'table_name' => $tableName,
            'record_id' => $recordId,
            'created_at' => now(),
        ]);
    }

    public function cleanupSession(string $demoSessionId): int
    {
        if ($demoSessionId === '') {
            return 0;
        }

        $records = DemoSandboxRecord::query()
            ->select('demo_sandbox_records.*')
            ->join('schools', 'schools.id', '=', 'demo_sandbox_records.school_id')
            ->where('schools.is_demo', true)
            ->where('demo_sandbox_records.demo_session_id', $demoSessionId)
            ->orderByDesc('demo_sandbox_records.id')
            ->get();

        return $this->deleteTrackedRecords($records);
    }

    public function cleanupExpiredSessions(): int
    {
        $ttlMinutes = max(5, (int) config('demo.session_ttl_minutes', 120));
        $cutoff = now()->subMinutes($ttlMinutes);

        $records = DemoSandboxRecord::query()
            ->select('demo_sandbox_records.*')
            ->join('schools', 'schools.id', '=', 'demo_sandbox_records.school_id')
            ->where('schools.is_demo', true)
            ->where('demo_sandbox_records.created_at', '<', $cutoff)
            ->orderByDesc('demo_sandbox_records.id')
            ->get();

        return $this->deleteTrackedRecords($records);
    }

    /**
     * @param \Illuminate\Support\Collection<int, DemoSandboxRecord> $records
     */
    private function deleteTrackedRecords($records): int
    {
        if ($records->isEmpty()) {
            return 0;
        }

        $deletedCount = 0;

        DB::transaction(function () use ($records, &$deletedCount) {
            foreach ($records as $record) {
                try {
                    DB::table($record->table_name)
                        ->where('id', $record->record_id)
                        ->delete();
                    $deletedCount++;
                } catch (\Throwable) {
                    // Ignore if already deleted or constrained; we still prune the tracking row below.
                }
            }

            DemoSandboxRecord::query()
                ->whereIn('id', $records->pluck('id')->all())
                ->delete();
        });

        return $deletedCount;
    }
}
