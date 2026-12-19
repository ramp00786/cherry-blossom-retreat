<?php

use App\Http\Middleware\AdminAuthenticate;
use App\Http\Middleware\AllowedMethods;
use App\Http\Middleware\HostGuard;
use App\Http\Middleware\NoCache;
use App\Http\Middleware\RedirectIfAdmin;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\ValidateCsrf;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend([HostGuard::class, AllowedMethods::class]);
        $middleware->append(SecurityHeaders::class);
        $middleware->web(replace: [ValidateCsrfToken::class => ValidateCsrf::class]);
        $middleware->alias([
            'admin.auth'  => AdminAuthenticate::class,
            'admin.guest' => RedirectIfAdmin::class,
            'nocache'     => NoCache::class,
        ]);
        // Never trust X-Forwarded-Host (no reverse proxy in front of the site).
        $middleware->trustProxies(at: []);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Expired form (CSRF) on the admin panel: back to the login page with a clear message.
        $exceptions->render(function (TokenMismatchException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Your session has expired. Please sign in again.'], 419);
            }
            return redirect()->route('admin.login')->with('status', 'Your session has expired. Please sign in again.');
        });
        $exceptions->dontReportDuplicates();
    })->create();
