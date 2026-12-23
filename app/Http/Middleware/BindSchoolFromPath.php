<?php

namespace App\Http\Middleware;

use App\Models\School;
use App\Services\SchoolContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Resolves {schoolSlug} from /s/{slug}/... routes into SchoolContext. */
class BindSchoolFromPath
{
    public function __construct(private SchoolContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $slug = (string) $request->route('schoolSlug', '');
        $school = School::query()
            ->where('slug', $slug)
            ->whereIn('status', ['active', 'trial'])
            ->first();

        if (! $school) {
            abort(404, 'School not found.');
        }

        $this->context->set($school, false);
        $request->attributes->set('school_path_slug', $slug);

        return $next($request);
    }
}
