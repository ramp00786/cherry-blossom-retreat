<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Security\Audit;
use App\Security\PasswordPolicy;
use App\Security\RecoveryCodes;
use App\Security\RsaKeys;
use App\Security\SecurePassword;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AccountController extends Controller
{
    public function index()
    {
        $admin = Auth::guard('admin')->user();
        return view('admin.account', [
            'admin' => $admin,
            'codesLeft' => RecoveryCodes::remaining($admin),
            'recentLogins' => AuditLog::where(fn ($q) => $q->where('admin_id', $admin->id)->orWhere('username', $admin->username))->whereIn('action', ['login', 'login_failed', 'account_locked'])
                ->latest('id')->limit(8)->get(),
            'rsaKey' => RsaKeys::publicSpki(),
            'nonce' => SecurePassword::issueNonce(),
        ]);
    }

    public function showPassword()
    {
        $admin = Auth::guard('admin')->user();
        return view('admin.password', [
            'admin' => $admin,
            'rsaKey' => RsaKeys::publicSpki(),
            'nonce' => SecurePassword::issueNonce(),
            'nonce2' => SecurePassword::issueNonce(),
            'nonce3' => SecurePassword::issueNonce(),
            'min' => PasswordPolicy::MIN,
        ]);
    }

    public function updatePassword(Request $request)
    {
        $admin = Auth::guard('admin')->user();
        $current = SecurePassword::read($request, 'current_password');
        $new = SecurePassword::read($request, 'password');
        $confirm = SecurePassword::read($request, 'password_confirmation');

        if ($current === null || $new === null || $confirm === null) {
            return back()->withErrors(['password' => 'The form expired. Please type the passwords again.']);
        }
        if (! Hash::check($current, $admin->password)) {
            Audit::log('password_change_failed', 'account', (string) $admin->id, status: 'failed');
            return back()->withErrors(['current_password' => 'Your current password is not correct.']);
        }
        if ($new !== $confirm) {
            return back()->withErrors(['password' => 'The two new passwords are not the same.']);
        }
        if ($problems = PasswordPolicy::problems($new, $admin)) {
            return back()->withErrors(['password' => implode(' ', $problems)]);
        }

        $wasForced = $admin->must_change_password;
        PasswordPolicy::change($admin, $new);
        $request->session()->regenerate(true);
        $admin->forceFill(['session_id' => $request->session()->getId()])->save();
        Audit::log('password_changed', 'account', (string) $admin->id);

        if (RecoveryCodes::remaining($admin) === 0) {
            session()->flash('new_codes', RecoveryCodes::regenerate($admin));
            Audit::log('recovery_codes_created', 'account', (string) $admin->id);
            return redirect()->route('admin.codes');
        }
        return redirect()->route($wasForced ? 'admin.dashboard' : 'admin.account')->with('toast', 'Password changed.');
    }

    public function codes()
    {
        $codes = session('new_codes');
        if (! $codes) return redirect()->route('admin.account');
        return view('admin.codes', ['codes' => $codes, 'admin' => Auth::guard('admin')->user()]);
    }

    public function regenerateCodes(Request $request)
    {
        $admin = Auth::guard('admin')->user();
        $current = SecurePassword::read($request, 'current_password');
        if ($current === null || ! Hash::check($current, $admin->password)) {
            Audit::log('recovery_codes_failed', 'account', (string) $admin->id, status: 'failed');
            return back()->withErrors(['codes' => 'Your password is not correct.']);
        }
        session()->flash('new_codes', RecoveryCodes::regenerate($admin));
        Audit::log('recovery_codes_created', 'account', (string) $admin->id);
        return redirect()->route('admin.codes');
    }

    public function updateProfile(Request $request)
    {
        $admin = Auth::guard('admin')->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', 'regex:/^[\pL .\'-]{2,60}$/u'],
        ], ['name.regex' => 'Use letters, spaces, dots and hyphens only.']);
        $old = $admin->name;
        $admin->name = trim($data['name']);
        $admin->save();
        Audit::log('profile_updated', 'account', (string) $admin->id, ['name' => $old], ['name' => $admin->name]);
        return back()->with('toast', 'Name updated.');
    }
}
