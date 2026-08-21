<?php

return [
    'headers_enabled' => env('SECURITY_HEADERS_ENABLED', true),
    'force_https' => env('APP_FORCE_HTTPS', false),
    'csp_enabled' => env('CSP_ENABLED', false),
    'trusted_hosts' => array_values(array_filter(array_map(
        static fn (string $host): string => strtolower(trim($host)),
        explode(',', (string) env('TRUSTED_HOSTS', ''))
    ))),
    'hsts_max_age' => (int) env('HSTS_MAX_AGE', 31536000),
];
