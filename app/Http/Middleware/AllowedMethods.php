<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Only GET and POST are accepted (checklist B2.3). */
class AllowedMethods
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->getRealMethod(), ['GET', 'POST'], true)) {
            return response('Method Not Allowed', 405, ['Allow' => 'GET, POST', 'Content-Type' => 'text/plain']);
        }
        return $next($request);
    }
}
