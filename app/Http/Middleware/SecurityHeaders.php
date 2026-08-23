<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $trustedHosts = config('security.trusted_hosts', []);
        if (app()->isProduction()) {
            if ($trustedHosts === [] || ! in_array(strtolower($request->getHost()), $trustedHosts, true)) {
                abort(400, 'Hôte non autorisé.');
            }

            if (! config('security.force_https') || ! config('security.headers_enabled') || ! config('security.csp_enabled') || ! config('session.secure') || ! config('session.encrypt')) {
                abort(503, 'Configuration de sécurité incomplète.');
            }
        }

        $response = $next($request);
        if (! config('security.headers_enabled', true)) {
            return $response;
        }

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $response->headers->set('Cross-Origin-Resource-Policy', 'same-origin');

        if ($request->isSecure() && app()->isProduction()) {
            $response->headers->set('Strict-Transport-Security', 'max-age='.config('security.hsts_max_age').'; includeSubDomains');
        }

        if (config('security.csp_enabled', false)) {
            $imgSources = config('security.csp_img_sources', ["'self'", 'data:', 'blob:']);
            $response->headers->set('Content-Security-Policy', implode('; ', [
                "default-src 'self'", "base-uri 'self'", "object-src 'none'", "frame-ancestors 'none'",
                "form-action 'self'", 'img-src '.implode(' ', $imgSources), "font-src 'self' data:",
                "style-src 'self' 'unsafe-inline'", "script-src 'self'", "connect-src 'self'", 'upgrade-insecure-requests',
            ]));
        }

        return $response;
    }
}
