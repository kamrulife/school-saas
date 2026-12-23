<?php

namespace App\Http\Controllers;

use App\Services\SchoolContext;
use Illuminate\Http\Response;

/** Serves the verification token when a custom domain already points here. */
class SaasDomainVerifyController extends Controller
{
    public function __invoke(SchoolContext $ctx): Response
    {
        $school = $ctx->school();
        if (! $school?->domain_verify_token) {
            abort(404);
        }

        return response($school->domain_verify_token, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }
}
