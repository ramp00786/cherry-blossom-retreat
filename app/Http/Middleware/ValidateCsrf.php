<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;

/**
 * CSRF check without the readable XSRF-TOKEN cookie: the token travels in a
 * hidden field / X-CSRF-TOKEN header only, so every cookie stays HttpOnly.
 */
class ValidateCsrf extends ValidateCsrfToken
{
    protected $addHttpCookie = false;
}
