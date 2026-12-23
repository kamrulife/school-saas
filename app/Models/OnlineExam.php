<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OnlineExam extends Model
{
    use BelongsToBranch, BelongsToSchool;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_published' => 'boolean',
            'shuffle' => 'boolean',
            'duration_minutes' => 'integer',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(OnlineExamQuestion::class)->orderBy('position')->orderBy('id');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(OnlineExamAttempt::class);
    }

    public function isOpen(): bool
    {
        return $this->is_published && now()->between($this->starts_at, $this->ends_at);
    }

    public function accepts(Student $student): bool
    {
        if ((int) $student->school_class_id !== (int) $this->school_class_id) {
            return false;
        }

        if ($this->section_id && (int) $student->section_id !== (int) $this->section_id) {
            return false;
        }

        if ($this->academic_session_id && (int) $student->academic_session_id !== (int) $this->academic_session_id) {
            return false;
        }

        return true;
    }
}
