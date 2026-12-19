<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rejects requests whose Host header is not ours (checklist A6.2 / B2.6).
 */
class HostGuard
{
    public function handle(Request $request, Closure $next): Response
    {
        $allowed = array_filter(array_map('trim', explode(',', (string) env('TRUSTED_HOSTS', ''))));
        $allowed[] = parse_url((string) config('app.url'), PHP_URL_HOST);
        $host = strtolower((string) $request->server('HTTP_HOST'));
        $host = preg_replace('/:\d+$/', '', $host);

        if ($host === '' || ! in_array($host, array_map('strtolower', $allowed), true)) {
            return response('Bad Request', 400, ['Content-Type' => 'text/plain']);
        }
        return $next($request);
    }
}
