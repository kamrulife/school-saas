<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class StudentLeave extends Model
{
    use BelongsToBranch, BelongsToSchool;

    public const TYPES = ['casual', 'sick', 'emergency', 'other'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['from_date' => 'date:Y-m-d', 'to_date' => 'date:Y-m-d'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function days(): int
    {
        if (! $this->from_date || ! $this->to_date) {
            return 0;
        }

        return $this->from_date->diffInDays($this->to_date) + 1;
    }

    public function attachmentUrl(): ?string
    {
        return $this->attachment ? "/leaves/students/{$this->id}/attachment" : null;
    }

    public function hasAttachment(): bool
    {
        return (bool) $this->attachment && Storage::disk('local')->exists($this->attachment);
    }
}
