<?php

namespace App\Http\Middleware;

use App\Support\ThemePreview;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Design 1–4 preview without saving the live theme (super admin or public /demo/{n}). */
class RememberThemePreview
{
    public function handle(Request $request, Closure $next): Response
    {
        $value = (string) $request->query('preview', '');

        if ($value === 'off') {
            ThemePreview::clear();
        } elseif (in_array($value, ['1', '2', '3', '4'], true)) {
            if ($request->user()?->isSuperAdmin()) {
                ThemePreview::enable($value, public: false);
            } elseif ($this->allowsPublicPreview($request)) {
                ThemePreview::enable($value, public: true);
            }
        }

        return $next($request);
    }

    private function allowsPublicPreview(Request $request): bool
    {
        if ($request->routeIs('public.demo')) {
            return true;
        }

        $demo = ThemePreview::school();
        if (! $demo) {
            return false;
        }

        $slug = (string) $request->route('schoolSlug', '');
        if ($slug !== '' && $slug === $demo->slug) {
            return true;
        }

        return ThemePreview::isDemoSchool();
    }
}
