<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

class Theme2Video extends Theme2Item
{
    use BelongsToSchool;

    protected static function booted(): void
    {
        static::addGlobalScope('kind', fn ($query) => $query->where('kind', 'video'));
        static::creating(function (self $item) {
            $item->kind = 'video';
        });
    }

    public function youtubeId(): ?string
    {
        if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/))([A-Za-z0-9_-]{11})~', (string) $this->url, $match)) {
            return $match[1];
        }

        return null;
    }
}
