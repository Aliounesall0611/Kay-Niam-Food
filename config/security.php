<?php

$configuredHosts = explode(',', (string) env('TRUSTED_HOSTS', ''));
$renderHost = (string) env('RENDER_EXTERNAL_HOSTNAME', '');

return [
    'headers_enabled' => env('SECURITY_HEADERS_ENABLED', true),
    'force_https' => env('APP_FORCE_HTTPS', false),
    'csp_enabled' => env('CSP_ENABLED', false),
    'trusted_hosts' => array_values(array_unique(array_filter(array_map(
        static fn (string $host): string => strtolower(trim($host)),
        [...$configuredHosts, $renderHost]
    )))),
    'hsts_max_age' => (int) env('HSTS_MAX_AGE', 31536000),
];
