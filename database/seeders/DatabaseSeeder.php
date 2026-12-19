<?php

namespace Database\Seeders;

use App\Cms\Content;
use App\Cms\Schema;
use App\Models\Admin;
use App\Models\Media;
use App\Models\Review;
use App\Models\SectionContent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * First-time setup: images → media library, current page text → sections,
 * the 50 reviews from the old js/reviews.js → reviews table, one admin.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedMedia();
        $this->seedSections();
        $this->seedReviews();
        $this->seedAdmin();
        Content::flush();
    }

    private function seedMedia(): void
    {
        foreach (glob(public_path('images/*.{jpg,jpeg,png,webp}'), GLOB_BRACE) as $file) {
            if (preg_match('/-sm\.\w+$/', $file)) continue; // phone copies are used automatically
            $path = 'images/' . basename($file);
            [$w, $h] = getimagesize($file);
            Media::firstOrCreate(['path' => $path], [
                'original_name' => basename($file),
                'mime' => mime_content_type($file),
                'size' => filesize($file),
                'width' => $w,
                'height' => $h,
                'is_builtin' => true,
            ]);
        }
    }

    private function seedSections(): void
    {
        $schema = app(Schema::class);
        foreach (Content::defaults() as $key => $data) {
            [$clean, $errors] = $schema->validate($key, $data);
            if ($errors) {
                throw new RuntimeException("Default content for [$key] is invalid: " . json_encode($errors));
            }
            SectionContent::firstOrCreate(['section' => $key], ['data' => $clean]);
        }
    }

    private function seedReviews(): void
    {
        if (Review::exists()) return;
        $js = file_get_contents(database_path('content/reviews-2026-11.js'));
        $str = '"((?:[^"\\\\]|\\\\.)*)"';
        preg_match_all("/\\{ n: $str, s: $str, r: ([0-9.]+), d: $str, t: $str \\}/u", $js, $m, PREG_SET_ORDER);
        if (count($m) < 50) throw new RuntimeException('Expected 50 reviews, found ' . count($m));

        foreach ($m as $i => $r) {
            $un = fn ($s) => json_decode('"' . $s . '"');
            Review::create([
                'name' => $un($r[1]), 'source' => $r[2], 'rating' => (float) $r[3],
                'review_date' => $un($r[4]), 'body' => $un($r[5]),
                'is_visible' => true, 'sort_order' => ($i + 1) * 10,
            ]);
        }
    }

    private function seedAdmin(): void
    {
        if (Admin::exists()) return;
        $password = self::temporaryPassword();
        Admin::create([
            'name' => 'Administrator',
            'username' => 'admin',
            'password' => $password,
            'must_change_password' => true,
        ]);
        $this->command?->getOutput()->writeln('');
        $this->command?->warn('  Admin created. Username: admin   Temporary password: ' . $password);
        $this->command?->warn('  You will be asked to change it at the first login. Write it down now.');
        $this->command?->getOutput()->writeln('');
    }

    public static function temporaryPassword(): string
    {
        $sets = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnpqrstuvwxyz', '23456789', '@#$%&*!?'];
        $chars = array_map(fn ($s) => $s[random_int(0, strlen($s) - 1)], $sets);
        $all = implode('', $sets);
        for ($i = 0; $i < 10; $i++) $chars[] = $all[random_int(0, strlen($all) - 1)];
        shuffle($chars);
        return implode('', $chars);
    }
}
