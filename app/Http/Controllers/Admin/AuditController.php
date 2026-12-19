<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

/** Read-only viewer: there are no routes to change or delete log entries. */
class AuditController extends Controller
{
    public const ACTIONS = [
        'login' => 'Signed in', 'logout' => 'Signed out', 'login_failed' => 'Wrong password', 'login_blocked' => 'Sign-in while locked',
        'account_locked' => 'Account locked', 'session_replaced' => 'Signed out (signed in elsewhere)', 'recovery_failed' => 'Wrong recovery code',
        'recovery_code_used' => 'Recovery code used', 'password_reset' => 'Password reset', 'password_changed' => 'Password changed',
        'password_change_failed' => 'Password change failed', 'recovery_codes_created' => 'New recovery codes', 'recovery_codes_failed' => 'Recovery codes – wrong password',
        'profile_updated' => 'Name changed', 'update' => 'Edited', 'restore' => 'Restored old version', 'create' => 'Added',
        'delete' => 'Deleted', 'reorder' => 'Re-ordered', 'upload' => 'Uploaded',
    ];

    public function index(Request $request)
    {
        $f = $request->validate([
            'module' => ['nullable', 'in:auth,account,section,media,review'],
            'status' => ['nullable', 'in:success,failed'],
            'from'   => ['nullable', 'date_format:Y-m-d'],
            'to'     => ['nullable', 'date_format:Y-m-d'],
            'q'      => ['nullable', 'string', 'max:40', 'regex:/^[\pL\pN ._@-]*$/u'],
        ]);

        $logs = AuditLog::with('admin:id,name')
            ->when($f['module'] ?? null, fn ($q, $v) => $q->where('module', $v))
            ->when($f['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($f['from'] ?? null, fn ($q, $v) => $q->where('created_at', '>=', $v . ' 00:00:00'))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->where('created_at', '<=', $v . ' 23:59:59'))
            ->when($f['q'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('username', 'like', '%' . addcslashes($v, '%_\\') . '%')
                ->orWhere('record_id', 'like', '%' . addcslashes($v, '%_\\') . '%')->orWhere('ip', 'like', addcslashes($v, '%_\\') . '%')))
            ->latest('id')->paginate(25)->withQueryString();

        return view('admin.audit', ['logs' => $logs, 'filters' => $f, 'actions' => self::ACTIONS]);
    }

    public function show(AuditLog $log)
    {
        return response()->json([
            'when' => $log->created_at?->format('d M Y, h:i:s A'),
            'action' => self::ACTIONS[$log->action] ?? $log->action,
            'module' => $log->module,
            'record' => $log->record_id,
            'user' => $log->username,
            'status' => $log->status,
            'ip' => $log->ip,
            'agent' => $log->user_agent,
            'old' => $log->old_value,
            'new' => $log->new_value,
        ]);
    }
}
