<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Fills `slug` from a title column. Keeps Bangla letters (Str::slug would drop them) and adds -2, -3... when taken.
 */
trait HasWebSlug
{
    protected static function bootHasWebSlug(): void
    {
        static::saving(function ($model) {
            $base = blank($model->slug) ? (string) $model->{$model->slugSource()} : (string) $model->slug;
            $model->slug = static::uniqueSlug(static::makeSlug($base), $model->getKey());
        });
    }

    protected function slugSource(): string
    {
        return 'title';
    }

    public static function makeSlug(string $text): string
    {
        $slug = trim(preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '-', mb_strtolower($text)), '-');

        return Str::limit($slug, 150, '') ?: Str::lower(Str::random(8));
    }

    protected static function uniqueSlug(string $base, mixed $ignoreId): string
    {
        $slug = $base;

        for ($i = 2; static::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
