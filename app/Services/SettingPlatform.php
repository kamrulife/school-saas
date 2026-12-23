<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/** Platform-level settings (school_id IS NULL) for SaaS billing credentials, etc. */
class SettingPlatform
{
    private const CACHE_KEY = 'site.settings.platform';

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = Cache::rememberForever(self::CACHE_KEY, fn () => Setting::query()
            ->whereNull('school_id')
            ->pluck('value', 'key')
            ->all());

        return $all[$key] ?? $default;
    }

    /** @param array<string, string|null> $values */
    public static function set(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::updateOrCreate(
                ['school_id' => null, 'key' => $key],
                ['value' => $value]
            );
        }

        Cache::forget(self::CACHE_KEY);
    }
}
