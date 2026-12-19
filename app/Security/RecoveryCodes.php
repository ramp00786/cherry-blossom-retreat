<?php

namespace App\Security;

use App\Models\Admin;
use Illuminate\Support\Facades\Hash;

/**
 * One-time recovery codes replace the "forgot password" e-mail (there is no
 * mail server). Shown once, stored only as hashes.
 */
class RecoveryCodes
{
    public const COUNT = 8;
    private const CHARS = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /** @return string[] the new plain codes (show them once) */
    public static function regenerate(Admin $admin): array
    {
        $admin->recoveryCodes()->delete();
        $codes = [];
        for ($i = 0; $i < self::COUNT; $i++) {
            $raw = '';
            for ($j = 0; $j < 12; $j++) $raw .= self::CHARS[random_int(0, strlen(self::CHARS) - 1)];
            $code = implode('-', str_split($raw, 4));
            $codes[] = $code;
            $admin->recoveryCodes()->create(['code_hash' => Hash::make($code)]);
        }
        return $codes;
    }

    public static function normalise(?string $code): string
    {
        $c = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $code));
        return strlen($c) === 12 ? implode('-', str_split($c, 4)) : '';
    }

    /** Uses up the matching code; false if none matches. */
    public static function consume(Admin $admin, string $code): bool
    {
        if ($code === '') return false;
        foreach ($admin->recoveryCodes()->whereNull('used_at')->get() as $row) {
            if (Hash::check($code, $row->code_hash)) {
                $row->used_at = now();
                $row->save();
                return true;
            }
        }
        return false;
    }

    public static function remaining(Admin $admin): int
    {
        return $admin->recoveryCodes()->whereNull('used_at')->count();
    }
}
