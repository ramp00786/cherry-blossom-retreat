<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security headers on every response (checklist B1.1–B1.3). The CSP has no
 * 'unsafe-inline' / 'unsafe-eval': all scripts and styles are external files.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $admin = $request->is(config('cms_admin.path') . '*');

        if ($admin) {
            $csp = "default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data: blob:; font-src 'self'; "
                 . "connect-src 'self'; frame-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'";
        } else {
            $ga = 'https://www.googletagmanager.com https://*.google-analytics.com https://*.analytics.google.com';
            $csp = "default-src 'self'; script-src 'self' https://www.googletagmanager.com; style-src 'self'; "
                 . "img-src 'self' data: $ga; font-src 'self'; connect-src 'self' $ga; "
                 . "frame-src https://www.google.com https://maps.google.com; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'";
        }
        if ($request->isSecure()) {
            $csp .= '; upgrade-insecure-requests';
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');
        }

        $h = $response->headers;
        $h->set('Content-Security-Policy', $csp);
        $h->set('X-Frame-Options', 'SAMEORIGIN');
        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=(), payment=(), usb=()');
        $h->set('Cross-Origin-Opener-Policy', 'same-origin');
        $h->set('Cross-Origin-Resource-Policy', 'same-origin');
        $h->remove('X-Powered-By');
        header_remove('X-Powered-By');

        return $response;
    }
}
