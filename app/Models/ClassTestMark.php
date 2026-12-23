<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassTestMark extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'marks' => 'float',
            'is_absent' => 'boolean',
        ];
    }

    public function classTest(): BelongsTo
    {
        return $this->belongsTo(ClassTest::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
