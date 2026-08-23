<?php

$configuredHosts = explode(',', (string) env('TRUSTED_HOSTS', ''));
$renderHost = (string) env('RENDER_EXTERNAL_HOSTNAME', '');

$imageHosts = array_values(array_filter(array_map(
    static fn (string $url): ?string => strtolower((string) parse_url(trim($url), PHP_URL_HOST)) ?: null,
    array_filter([(string) env('AWS_URL', ''), (string) env('AWS_ENDPOINT', '')])
)));

$extraImgHosts = array_map(
    static fn (string $host): string => strpos($host, '*') !== false ? $host : 'https://'.$host,
    array_filter(explode(',', (string) env('CSP_IMG_SRC_EXTRA', '')))
);

$cspImgSources = array_values(array_unique(array_filter([
    "'self'",
    'data:',
    'blob:',
    ...$extraImgHosts,
    ...array_map(static fn (string $host): string => 'https://'.$host, $imageHosts),
])));

return [
    'headers_enabled' => env('SECURITY_HEADERS_ENABLED', true),
    'force_https' => env('APP_FORCE_HTTPS', false),
    'csp_enabled' => env('CSP_ENABLED', false),
    'trusted_hosts' => array_values(array_unique(array_filter(array_map(
        static fn (string $host): string => strtolower(trim($host)),
        [...$configuredHosts, $renderHost]
    )))),
    'hsts_max_age' => (int) env('HSTS_MAX_AGE', 31536000),
    'csp_img_sources' => $cspImgSources,
];
