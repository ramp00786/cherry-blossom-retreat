<?php

namespace App\Security;

/**
 * Self-hosted image CAPTCHA (checklist A1.5): server-validated, single-use,
 * expires after 5 minutes. No third-party script is loaded.
 */
class Captcha
{
    private const KEY = 'captcha';
    private const CHARS = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    private const LENGTH = 5;

    public static function image(): string
    {
        $code = '';
        for ($i = 0; $i < self::LENGTH; $i++) $code .= self::CHARS[random_int(0, strlen(self::CHARS) - 1)];
        session([self::KEY => ['hash' => hash('sha256', $code . config('app.key')), 'exp' => time() + 300]]);

        $w = 190; $h = 64;
        $img = imagecreatetruecolor($w, $h);
        imagefill($img, 0, 0, imagecolorallocate($img, 251, 246, 240));

        for ($i = 0; $i < 6; $i++) { // background curves
            $c = imagecolorallocate($img, random_int(200, 235), random_int(170, 210), random_int(180, 215));
            imagesetthickness($img, random_int(1, 2));
            imagearc($img, random_int(0, $w), random_int(0, $h), random_int(60, 220), random_int(30, 120), random_int(0, 360), random_int(0, 360), $c);
        }

        $x = 14;
        foreach (str_split($code) as $ch) { // each letter drawn small, then scaled and tilted
            $glyph = imagecreatetruecolor(12, 16);
            imagefill($glyph, 0, 0, imagecolorallocatealpha($glyph, 0, 0, 0, 127));
            imagesavealpha($glyph, true);
            imagealphablending($glyph, false);
            imagefilledrectangle($glyph, 0, 0, 12, 16, imagecolorallocatealpha($glyph, 0, 0, 0, 127));
            imagealphablending($glyph, true);
            imagestring($glyph, 5, 2, 0, $ch, imagecolorallocate($glyph, random_int(20, 90), random_int(10, 50), random_int(40, 90)));
            $rot = imagerotate($glyph, random_int(-22, 22), imagecolorallocatealpha($glyph, 0, 0, 0, 127));
            $size = random_int(36, 44);
            imagecopyresampled($img, $rot, $x, random_int(2, 14), 0, 0, (int) ($size * 0.8), $size, imagesx($rot), imagesy($rot));
            imagedestroy($glyph); imagedestroy($rot);
            $x += random_int(30, 35);
        }

        for ($i = 0; $i < 3; $i++) { // strike lines
            imagesetthickness($img, 2);
            imageline($img, 0, random_int(10, $h - 10), $w, random_int(10, $h - 10), imagecolorallocate($img, random_int(120, 180), random_int(60, 110), random_int(90, 140)));
        }
        for ($i = 0; $i < 260; $i++) { // speckles
            imagesetpixel($img, random_int(0, $w - 1), random_int(0, $h - 1), imagecolorallocate($img, random_int(100, 220), random_int(100, 200), random_int(100, 200)));
        }

        ob_start();
        imagepng($img);
        imagedestroy($img);
        return ob_get_clean();
    }

    /** Checks the answer and always clears the stored code (single use). */
    public static function check(?string $answer): bool
    {
        $stored = session()->pull(self::KEY);
        if (app()->environment('local') && config('cms_admin.captcha_test_bypass')) return true;
        if (! is_array($stored) || ($stored['exp'] ?? 0) < time() || ! is_string($answer)) return false;
        $answer = strtoupper(trim($answer));
        if (! preg_match('/^[A-Z0-9]{' . self::LENGTH . '}$/', $answer)) return false;
        return hash_equals($stored['hash'], hash('sha256', $answer . config('app.key')));
    }
}
