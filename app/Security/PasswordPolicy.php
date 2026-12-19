<?php

namespace App\Security;

use App\Models\Admin;
use Illuminate\Support\Facades\Hash;

/**
 * Server-side password rules (checklist A1.2, A1.3).
 */
class PasswordPolicy
{
    public const MIN = 10;
    public const MAX = 64;
    public const HISTORY = 5;

    private const COMMON = ['password', 'passw0rd', 'welcome', 'admin', 'administrator', 'qwerty', 'letmein', 'cherry',
        'blossom', 'retreat', 'kollam', 'kerala', 'homestay', '123456', '12345678', 'iloveyou', 'abc123', 'india'];

    /** @return string[] human-readable problems (empty when the password is fine) */
    public static function problems(string $password, Admin $admin): array
    {
        $p = [];
        $len = mb_strlen($password);
        if ($len < self::MIN) $p[] = 'Use at least ' . self::MIN . ' characters.';
        if ($len > self::MAX) $p[] = 'Use at most ' . self::MAX . ' characters.';
        if (! preg_match('/[a-z]/', $password)) $p[] = 'Add a small letter (a–z).';
        if (! preg_match('/[A-Z]/', $password)) $p[] = 'Add a capital letter (A–Z).';
        if (! preg_match('/[0-9]/', $password)) $p[] = 'Add a number (0–9).';
        if (! preg_match('/[^A-Za-z0-9]/', $password)) $p[] = 'Add a symbol, e.g. @ # $ % & * !';

        $lower = mb_strtolower($password);
        if (str_contains($lower, mb_strtolower($admin->username)) || str_contains($lower, mb_strtolower($admin->name))) {
            $p[] = 'Do not use your username or name in the password.';
        }
        foreach (self::COMMON as $word) {
            if (str_contains($lower, $word)) { $p[] = 'Avoid common words such as "' . $word . '".'; break; }
        }

        if (! $p) {
            $old = $admin->passwordHistories()->latest('id')->limit(self::HISTORY)->pluck('password')->push($admin->password);
            foreach ($old as $hash) {
                if (Hash::check($password, $hash)) { $p[] = 'You used this password recently. Choose a new one.'; break; }
            }
        }
        return $p;
    }

    public static function change(Admin $admin, string $password): void
    {
        $admin->passwordHistories()->create(['password' => $admin->password]);
        $keep = $admin->passwordHistories()->latest('id')->limit(self::HISTORY)->pluck('id');
        $admin->passwordHistories()->whereNotIn('id', $keep)->delete();

        $admin->password = $password;
        $admin->must_change_password = false;
        $admin->password_changed_at = now();
        $admin->save();
    }
}
