<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Security\Audit;
use App\Security\Captcha;
use App\Security\PasswordPolicy;
use App\Security\RecoveryCodes;
use App\Security\RsaKeys;
use App\Security\SecurePassword;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    private const GENERIC_FAIL = 'Invalid username or password.';

    public function showLogin()
    {
        return view('admin.auth.login', $this->formData());
    }

    public function captcha()
    {
        return response(Captcha::image(), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
        ]);
    }

    public function login(Request $request)
    {
        if ($wait = $this->tooManyAttempts($request, 'login')) {
            return $this->failBack("Too many attempts from your network. Please wait $wait seconds and try again.");
        }

        $username = (string) $request->input('username', '');
        $captchaOk = Captcha::check($request->input('captcha'));
        $password = SecurePassword::read($request, 'password');

        if (! preg_match('/^[A-Za-z0-9._-]{3,40}$/', $username)) {
            return $this->failBack(self::GENERIC_FAIL, $username);
        }
        if (! $captchaOk) {
            return $this->failBack('The security code did not match. Please type the new code.', $username);
        }
        if ($password === null) {
            return $this->failBack('The form expired. Please type your password again.', $username);
        }

        $admin = Admin::where('username', $username)->first();

        if ($admin?->isLocked()) {
            Audit::log('login_blocked', 'auth', (string) $admin->id, status: 'failed', username: $username);
            return $this->failBack($this->lockMessage($admin), $username);
        }

        // Always run a hash check so response time does not reveal valid usernames.
        $valid = Hash::check($password, $admin?->password ?? '$2y$12$NBfTqITJ1Q10Klt3WRnpQODAtsBE8xxNEMuJo81rIz8SUUZhUsRPm');

        if (! $admin || ! $valid) {
            Audit::log('login_failed', 'auth', $admin?->id ? (string) $admin->id : null, status: 'failed', username: $username);
            if ($admin && $this->registerFailure($admin)) {
                return $this->failBack($this->lockMessage($admin), $username);
            }
            return $this->failBack(self::GENERIC_FAIL, $username);
        }

        $this->signIn($request, $admin);
        Audit::log('login', 'auth', (string) $admin->id);

        return $admin->must_change_password
            ? redirect()->route('admin.password')
            : redirect()->route('admin.dashboard');
    }

    public function logout(Request $request)
    {
        $admin = Auth::guard('admin')->user();
        if ($admin) {
            Audit::log('logout', 'auth', (string) $admin->id);
            $admin->forceFill(['session_id' => null])->save();
        }
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('admin.login')->with('status', 'You have signed out.');
    }

    /** Keeps the session alive when the admin clicks "Stay signed in". */
    public function ping()
    {
        return response()->json(['ok' => true, 'lifetime' => (int) config('session.lifetime') * 60]);
    }

    /* ---------------- Recovery (instead of a reset e-mail) ---------------- */

    public function showRecover()
    {
        return view('admin.auth.recover', $this->formData());
    }

    public function recover(Request $request)
    {
        if ($wait = $this->tooManyAttempts($request, 'recover')) {
            return $this->failBack("Too many attempts. Please wait $wait seconds and try again.");
        }
        $username = (string) $request->input('username', '');
        $fail = 'The username or recovery code is not correct.';

        if (! Captcha::check($request->input('captcha'))) {
            return $this->failBack('The security code did not match. Please type the new code.', $username);
        }
        $admin = preg_match('/^[A-Za-z0-9._-]{3,40}$/', $username) ? Admin::where('username', $username)->first() : null;

        if ($admin?->isLocked()) {
            return $this->failBack($this->lockMessage($admin), $username);
        }
        if (! $admin || ! RecoveryCodes::consume($admin, RecoveryCodes::normalise($request->input('code')))) {
            Audit::log('recovery_failed', 'auth', $admin?->id ? (string) $admin->id : null, status: 'failed', username: $username);
            if ($admin && $this->registerFailure($admin)) return $this->failBack($this->lockMessage($admin), $username);
            return $this->failBack($fail, $username);
        }

        Audit::log('recovery_code_used', 'auth', (string) $admin->id, username: $username);
        $request->session()->regenerate();
        session(['recovery' => ['admin' => $admin->id, 'exp' => time() + 600]]);
        return redirect()->route('admin.reset');
    }

    public function showReset()
    {
        abort_unless($this->recoveryAdmin(), 403);
        return view('admin.auth.reset', $this->formData());
    }

    public function reset(Request $request)
    {
        $admin = $this->recoveryAdmin();
        if (! $admin) {
            return redirect()->route('admin.recover')->with('status', 'That reset link has expired. Please start again.');
        }
        $new = SecurePassword::read($request, 'password');
        $confirm = SecurePassword::read($request, 'password_confirmation');

        if ($new === null || $confirm === null) {
            return back()->withErrors(['password' => 'The form expired. Please type the passwords again.']);
        }
        if ($new !== $confirm) {
            return back()->withErrors(['password' => 'The two passwords are not the same.']);
        }
        if ($problems = PasswordPolicy::problems($new, $admin)) {
            return back()->withErrors(['password' => implode(' ', $problems)]);
        }

        PasswordPolicy::change($admin, $new);
        $admin->forceFill(['failed_attempts' => 0, 'locked_until' => null, 'session_id' => null])->save();
        DB::table('sessions')->where('user_id', $admin->id)->delete(); // sign out everywhere
        session()->forget('recovery');
        Audit::log('password_reset', 'auth', (string) $admin->id, username: $admin->username);

        $left = RecoveryCodes::remaining($admin);
        return redirect()->route('admin.login')->with('status', "Password changed. Please sign in with the new password. You have $left recovery code(s) left.");
    }

    /* ---------------- helpers ---------------- */

    private function formData(): array
    {
        return ['rsaKey' => RsaKeys::publicSpki(), 'nonce' => SecurePassword::issueNonce(), 'nonce2' => SecurePassword::issueNonce()];
    }

    private function signIn(Request $request, Admin $admin): void
    {
        Auth::guard('admin')->login($admin);
        $request->session()->regenerate(true);
        $sid = $request->session()->getId();

        // One active session per admin: remove any other session of this account.
        DB::table('sessions')->where('user_id', $admin->id)->where('id', '!=', $sid)->delete();

        $admin->forceFill([
            'failed_attempts' => 0, 'locked_until' => null, 'session_id' => $sid,
            'last_login_at' => now(), 'last_login_ip' => $request->ip(),
        ])->save();
    }

    /** @return bool true when this failure locked the account */
    private function registerFailure(Admin $admin): bool
    {
        $max = config('cms_admin.lockout.attempts');
        $admin->failed_attempts = $admin->failed_attempts + 1;
        $locked = $admin->failed_attempts >= $max;
        if ($locked) {
            $admin->failed_attempts = 0;
            $admin->locked_until = now()->addMinutes(config('cms_admin.lockout.minutes'));
            Audit::log('account_locked', 'auth', (string) $admin->id, status: 'failed', username: $admin->username);
        }
        $admin->save();
        return $locked;
    }

    private function lockMessage(Admin $admin): string
    {
        $min = max(1, (int) ceil(now()->diffInSeconds($admin->locked_until, true) / 60));
        return "Too many failed attempts. This account is locked for $min more minute(s).";
    }

    private function tooManyAttempts(Request $request, string $name): ?int
    {
        $key = "$name:" . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            return RateLimiter::availableIn($key);
        }
        RateLimiter::hit($key, 60);
        return null;
    }

    private function failBack(string $message, string $username = '')
    {
        return back()->withErrors(['login' => $message])->withInput(['username' => mb_substr($username, 0, 40)]);
    }

    private function recoveryAdmin(): ?Admin
    {
        $r = session('recovery');
        if (! is_array($r) || ($r['exp'] ?? 0) < time()) return null;
        return Admin::find($r['admin'] ?? 0);
    }
}
