<?php

namespace App\Support;

use App\Models\School;
use App\Services\SchoolContext;

/** Session-only design 1–4 preview; never written to school settings. */
class ThemePreview
{
    public static function school(): ?School
    {
        return School::query()->where('slug', 'school1')->first()
            ?? School::query()->whereIn('status', ['active', 'trial'])->orderBy('id')->first();
    }

    public static function isDemoSchool(?School $school = null): bool
    {
        $school ??= app(SchoolContext::class)->school();
        $demo = self::school();

        return $school !== null && $demo !== null && $school->id === $demo->id;
    }

    /** Active preview theme for the current request, or null. */
    public static function active(): ?string
    {
        $request = request();
        $theme = (string) $request->session()->get('theme_preview', '');
        if (! in_array($theme, ['1', '2', '3', '4'], true)) {
            return null;
        }

        if ($request->user()?->isSuperAdmin()) {
            return $theme;
        }

        $public = filter_var($request->session()->get('theme_preview_public'), FILTER_VALIDATE_BOOLEAN);
        if ($public && self::isDemoSchool()) {
            return $theme;
        }

        return null;
    }

    public static function enable(string $theme, bool $public = false): void
    {
        if (! in_array($theme, ['1', '2', '3', '4'], true)) {
            return;
        }

        $session = request()->session();
        $session->put('theme_preview', $theme);
        if ($public) {
            $session->put('theme_preview_public', true);
        } else {
            $session->forget('theme_preview_public');
        }
    }

    public static function clear(): void
    {
        request()->session()->forget(['theme_preview', 'theme_preview_public']);
    }
}
