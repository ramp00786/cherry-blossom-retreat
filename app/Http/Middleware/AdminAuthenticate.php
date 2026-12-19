<?php

namespace App\Http\Middleware;

use App\Security\Audit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin pages: must be signed in, only one active session per admin (A2.2),
 * and a forced password change before anything else (A1.8).
 */
class AdminAuthenticate
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('admin');
        $admin = $guard->user();

        if (! $admin) {
            return $this->toLogin($request, 'Please sign in to continue.');
        }

        if ($admin->session_id !== $request->session()->getId()) {
            Audit::log('session_replaced', 'auth', (string) $admin->id);
            $guard->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return $this->toLogin($request, 'You were signed out because this account signed in somewhere else.');
        }

        $allowed = ['admin.password', 'admin.password.update', 'admin.logout', 'admin.ping', 'admin.codes'];
        if ($admin->must_change_password && ! in_array($request->route()?->getName(), $allowed, true)) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Please change your password first.'], 403)
                : redirect()->route('admin.password');
        }

        return $next($request);
    }

    private function toLogin(Request $request, string $message): Response
    {
        return $request->expectsJson()
            ? response()->json(['message' => $message, 'login' => route('admin.login')], 401)
            : redirect()->route('admin.login')->with('status', $message);
    }
}
