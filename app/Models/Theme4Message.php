<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

class Theme4Message extends Theme4Item
{
    use BelongsToSchool;

    protected static function booted(): void
    {
        static::addGlobalScope('kind', fn ($query) => $query->where('kind', 'message'));
        static::creating(function (self $item) {
            $item->kind = 'message';
        });
    }

    /** Speech linked to a Theme 4 demo speech page. */
    public static function forDemoPage(string $page): ?self
    {
        if (! in_array($page, ['president', 'principal'], true)) {
            return null;
        }

        $path = '/demo/'.$page;
        $byUrl = static::query()->whereIn('url', [$path, $path.'/'])->orderBy('position')->orderBy('id')->first();
        if ($byUrl) {
            return $byUrl;
        }

        $needle = $page === 'president' ? 'সভাপতি' : 'প্রিন্সিপাল';

        return static::query()->where('title', 'like', '%'.$needle.'%')->orderBy('position')->orderBy('id')->first();
    }
}
