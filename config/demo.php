<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Allow Multiple Demo Schools
    |--------------------------------------------------------------------------
    |
    | When false (default), marking a school as demo clears the is_demo flag
    | on all other schools. When true, multiple schools can retain is_demo = true
    | and the most recently selected one (demo_selected_at) is primary.
    |
    */
    'allow_multiple' => (bool) env('DEMO_ALLOW_MULTIPLE_SCHOOLS', false),

    /*
    |--------------------------------------------------------------------------
    | Demo Session Sandbox TTL (Minutes)
    |--------------------------------------------------------------------------
    |
    | Records created in a demo admin session older than this TTL are eligible
    | for scheduled cleanup via `php artisan demo:cleanup-expired`.
    |
    */
    'session_ttl_minutes' => (int) env('DEMO_SESSION_TTL_MINUTES', 120),
];
