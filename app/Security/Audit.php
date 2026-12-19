<?php

namespace App\Security;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class Audit
{
    /** Keys that must never be written to the audit trail. */
    private const SECRET_KEYS = ['password', 'password_confirmation', 'current_password', 'code', 'captcha', 'token', '_token'];

    public static function log(string $action, string $module, ?string $recordId = null, mixed $old = null, mixed $new = null,
                               string $status = 'success', ?string $username = null): void
    {
        $admin = Auth::guard('admin')->user();
        $request = request();

        AuditLog::create([
            'admin_id'   => $admin?->id,
            'username'   => Str::limit($username ?? $admin?->username ?? '', 40, ''),
            'action'     => $action,
            'module'     => $module,
            'record_id'  => $recordId,
            'old_value'  => self::scrub($old),
            'new_value'  => self::scrub($new),
            'status'     => $status,
            'ip'         => $request?->ip(),
            'user_agent' => Str::limit((string) $request?->userAgent(), 250, ''),
            'created_at' => now(),
        ]);
    }

    private static function scrub(mixed $value): mixed
    {
        if (! is_array($value)) return $value;
        foreach ($value as $k => $v) {
            if (in_array($k, self::SECRET_KEYS, true)) $value[$k] = '[hidden]';
            elseif (is_array($v)) $value[$k] = self::scrub($v);
        }
        return $value;
    }
}
