<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentDocument extends Model
{
    public const TYPES = ['birth_certificate', 'previous_marksheet', 'nid_copy', 'other'];

    protected $fillable = ['student_id', 'type', 'title', 'path', 'mime', 'size'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
