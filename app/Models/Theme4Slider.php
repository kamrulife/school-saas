<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

class Theme4Slider extends Theme4Item
{
    use BelongsToSchool;

    protected static function booted(): void
    {
        static::addGlobalScope('kind', fn ($query) => $query->where('kind', 'slider'));
        static::creating(function (self $item) {
            $item->kind = 'slider';
        });
    }
}
