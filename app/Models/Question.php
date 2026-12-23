<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Question extends Model
{
    use BelongsToSchool;

    public const TYPES = ['single', 'multi', 'true_false', 'descriptive'];

    public const LEVELS = ['easy', 'medium', 'hard'];

    protected $fillable = [
        'school_id',
        'type', 'level', 'school_class_id', 'section_id', 'subject_id', 'question_group_id',
        'question', 'option_1', 'option_2', 'option_3', 'option_4', 'answer', 'mark', 'created_by',
    ];

    protected function casts(): array
    {
        return ['mark' => 'float'];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(QuestionGroup::class, 'question_group_id');
    }

    /** Correct option numbers for choice questions, e.g. [1, 3]. */
    public function correctOptions(): array
    {
        if (! in_array($this->type, ['single', 'multi'], true)) {
            return [];
        }

        return array_values(array_filter(array_map('intval', explode(',', (string) $this->answer))));
    }
}
