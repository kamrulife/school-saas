<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Central (platform) domains
    |--------------------------------------------------------------------------
    | Hosts that serve the SaaS marketing site and Super Admin — not a school.
    */
    'central_domains' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('SAAS_CENTRAL_DOMAINS', 'localhost,127.0.0.1,::1,surokkhait.com,www.surokkhait.com'))
    ))),

    /*
    |--------------------------------------------------------------------------
    | Fallback school on unknown host (local / single-tenant transition)
    |--------------------------------------------------------------------------
    */
    'fallback_school_id' => (int) env('SAAS_FALLBACK_SCHOOL_ID', 1),

    /*
    |--------------------------------------------------------------------------
    | Path tenancy (/s/{slug}) — ideal for localhost / XAMPP
    | Set false in production if you only use real subdomains.
    |--------------------------------------------------------------------------
    */
    'path_tenancy' => filter_var(env('SAAS_PATH_TENANCY', true), FILTER_VALIDATE_BOOL),

    /*
    |--------------------------------------------------------------------------
    | SSLCommerz (platform billing)
    |--------------------------------------------------------------------------
    */
    'sslcommerz' => [
        'store_id' => env('SSLCOMMERZ_STORE_ID', ''),
        'store_password' => env('SSLCOMMERZ_STORE_PASSWORD', ''),
        'sandbox' => filter_var(env('SSLCOMMERZ_SANDBOX', true), FILTER_VALIDATE_BOOL),
    ],

];
