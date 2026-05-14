<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds the response headers required by UMDC-ISP-2026-02 §4.11.1
 * (Security Misconfiguration Prevention — OWASP A05:2021).
 *
 * HSTS is only emitted on HTTPS requests so local HTTP dev does not
 * tattoo a no-HTTP-allowed pin into the browser's HSTS cache.
 *
 * The CSP allows the two CDNs the app currently loads from
 * (jsdelivr for Bootstrap, cdnjs for Font Awesome) plus 'unsafe-inline'
 * for the legacy inline style/script in the existing Blade views.
 * Tightening to nonces is a P3 task — out of scope for P2-E.
 */
class SecureHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'same-origin');
        $response->headers->set(
            'Permissions-Policy',
            'geolocation=(), microphone=(), camera=(), payment=()'
        );

        if ($request->secure()) {
            $response->headers->set(
                'Strict-Transport-Security',
                'max-age=15552000; includeSubDomains'
            );
        }

        $csp = "default-src 'self'; "
             . "img-src 'self' data:; "
             . "style-src 'self' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com 'unsafe-inline'; "
             . "font-src 'self' https://cdnjs.cloudflare.com data:; "
             . "script-src 'self' https://cdn.jsdelivr.net 'unsafe-inline'; "
             . "frame-ancestors 'self'; "
             . "base-uri 'self'; "
             . "form-action 'self'";
        $response->headers->set('Content-Security-Policy', $csp);

        return $response;
    }
}
