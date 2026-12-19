<?php

namespace App\Http\Controllers\Admin;

use App\Cms\Content;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Media;
use App\Models\Review;
use App\Models\SectionContent;
use App\Security\RecoveryCodes;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $admin = Auth::guard('admin')->user();
        $content = Content::all();
        $sections = config('cms.sections');
        $rows = SectionContent::pluck('updated_at', 'section');

        $cards = [];
        foreach ($sections as $key => $def) {
            $cards[] = [
                'key' => $key, 'title' => $def['title'], 'icon' => $def['icon'], 'description' => $def['description'],
                'hidden' => ! empty($def['can_hide']) && ($content[$key]['_visible'] ?? true) === false,
                'updated' => $rows[$key] ?? null,
            ];
        }

        $previousLogin = AuditLog::where('admin_id', $admin->id)->where('action', 'login')->latest('id')->skip(1)->first();
        $failedSince = AuditLog::where('username', $admin->username)->whereIn('action', ['login_failed', 'recovery_failed'])
            ->when($previousLogin, fn ($q) => $q->where('created_at', '>', $previousLogin->created_at))->count();

        return view('admin.dashboard', [
            'admin' => $admin,
            'cards' => $cards,
            'stats' => [
                'sections' => count($sections),
                'hidden' => collect($cards)->where('hidden', true)->count(),
                'reviews' => Review::where('is_visible', true)->count(),
                'reviewsTotal' => Review::count(),
                'media' => Media::count(),
            ],
            'activity' => AuditLog::with('admin:id,name')->whereNotIn('module', ['auth'])->latest('id')->limit(8)->get(),
            'previousLogin' => $previousLogin,
            'failedSince' => $failedSince,
            'codesLeft' => RecoveryCodes::remaining($admin),
            'gaOn' => ! empty($content['settings']['ga_id']),
        ]);
    }
}
