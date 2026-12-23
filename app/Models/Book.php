<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    use BelongsToBranch, BelongsToSchool;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'copies' => 'integer',
            'published_year' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function issues(): HasMany
    {
        return $this->hasMany(BookIssue::class);
    }

    public function openIssues(): HasMany
    {
        return $this->hasMany(BookIssue::class)->whereNull('returned_on');
    }

    public function availableCopies(): int
    {
        return max(0, (int) $this->copies - (int) $this->open_issues_count);
    }
}
