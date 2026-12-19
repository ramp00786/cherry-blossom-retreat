<?php

namespace App\Cms;

use App\Models\Media;

/**
 * Reads config/cms.php and validates / cleans submitted section data.
 *
 * Everything is checked on the server against a whitelist: unknown keys are
 * dropped, every string has a maximum length, HTML characters are refused,
 * links must be internal anchors, https://, tel: or mailto:, and images must
 * already exist in the Media Library.
 */
class Schema
{
    /** @var array<string, string> image paths known to the media library */
    private ?array $mediaPaths = null;

    public function sections(): array
    {
        return config('cms.sections');
    }

    public function has(string $key): bool
    {
        return isset(config('cms.sections')[$key]);
    }

    public function section(string $key): array
    {
        $s = config('cms.sections')[$key] ?? null;
        abort_if($s === null, 404);
        return $s;
    }

    /**
     * @return array{0: array, 1: array<string,string>} cleaned data and errors keyed by dot path
     */
    public function validate(string $sectionKey, mixed $input): array
    {
        $section = $this->section($sectionKey);
        $errors = [];
        $input = is_array($input) ? $input : [];
        $clean = $this->cleanFields($section['fields'], $input, '', $errors);

        if (! empty($section['can_hide'])) {
            $clean['_visible'] = $this->bool($input['_visible'] ?? true);
        }

        return [$clean, $errors];
    }

    private function cleanFields(array $fields, array $input, string $prefix, array &$errors): array
    {
        $out = [];
        foreach ($fields as $name => $field) {
            $path = $prefix === '' ? $name : "$prefix.$name";
            $out[$name] = $this->cleanField($field, $input[$name] ?? null, $path, $errors);
        }
        return $out;
    }

    private function cleanField(array $f, mixed $v, string $path, array &$errors): mixed
    {
        $label = $f['label'] ?? $path;
        $optional = ! empty($f['optional']);

        switch ($f['type']) {
            case 'text':
            case 'textarea':
                return $this->cleanText($f, $v, $path, $errors, $f['type'] === 'textarea');

            case 'link':
                $s = $this->scalarString($v);
                if ($s === '') {
                    if (! $optional) $errors[$path] = "$label is required.";
                    return $optional ? null : '';
                }
                if (mb_strlen($s) > ($f['max'] ?? 400)) {
                    $errors[$path] = "$label is too long.";
                } elseif (! self::isSafeLink($s)) {
                    $errors[$path] = 'Use a section (e.g. #book), a full https:// address, tel:+91… or mailto:…';
                }
                return $s;

            case 'image':
                $s = $this->scalarString($v);
                if ($s === '') {
                    if (! $optional) $errors[$path] = 'Please choose a photo.';
                    return $optional ? null : '';
                }
                if (! isset($this->mediaPaths()[$s])) {
                    $errors[$path] = 'This photo is not in the Media Library. Please choose it again.';
                }
                return $s;

            case 'icon':
                $s = $this->scalarString($v);
                if (! array_key_exists($s, config('cms_icons.amenity'))) {
                    $errors[$path] = 'Please pick an icon.';
                }
                return $s;

            case 'symbol':
                $s = $this->scalarString($v);
                if (! in_array($s, config('cms.symbols'), true)) {
                    $errors[$path] = 'Please pick a symbol from the list.';
                }
                return $s;

            case 'number':
                if (! is_numeric($v)) {
                    $errors[$path] = "$label must be a number.";
                    return $f['min'] ?? 0;
                }
                $n = (float) $v;
                if ($n < ($f['min'] ?? PHP_INT_MIN) || $n > ($f['max'] ?? PHP_INT_MAX)) {
                    $errors[$path] = "$label must be between {$f['min']} and {$f['max']}.";
                }
                $decimals = isset($f['step']) && $f['step'] < 1 ? strlen(substr(strrchr((string) $f['step'], '.'), 1)) : 0;
                return round($n, $decimals);

            case 'select':
                $s = $this->scalarString($v);
                if (! array_key_exists($s, $f['options'])) {
                    $errors[$path] = "Please choose a value for $label.";
                    return array_key_first($f['options']);
                }
                return $s;

            case 'toggle':
                return $this->bool($v);

            case 'tags':
                $list = is_array($v) ? array_values($v) : [];
                if (count($list) > ($f['max_items'] ?? 10)) {
                    $errors[$path] = 'Too many tags (max ' . ($f['max_items'] ?? 10) . ').';
                    $list = array_slice($list, 0, $f['max_items'] ?? 10);
                }
                $tags = [];
                foreach ($list as $i => $t) {
                    $t = $this->cleanText(['max' => $f['max'] ?? 20, 'label' => 'Tag'], $t, "$path.$i", $errors, false);
                    if ($t !== '') $tags[] = $t;
                }
                return $tags;

            case 'repeater':
                $list = is_array($v) ? array_values(array_filter($v, 'is_array')) : [];
                $min = $f['min'] ?? 0;
                $max = $f['max'] ?? 50;
                if (count($list) < $min) $errors[$path] = "$label needs at least $min item(s).";
                if (count($list) > $max) {
                    $errors[$path] = "$label can have at most $max items.";
                    $list = array_slice($list, 0, $max);
                }
                $items = [];
                foreach ($list as $i => $item) {
                    $clean = $this->cleanFields($f['fields'], $item, "$path.$i", $errors);
                    if ($this->bool($item['_hidden'] ?? false)) $clean['_hidden'] = true;
                    $items[] = $clean;
                }
                return $items;
        }

        return null;
    }

    private function cleanText(array $f, mixed $v, string $path, array &$errors, bool $multiline): ?string
    {
        $label = $f['label'] ?? 'This field';
        $s = $this->scalarString($v);
        // Remove control characters; keep line breaks only in multi-line fields.
        $s = preg_replace($multiline ? '/[^\P{C}\n]/u' : '/\p{C}/u', '', $s) ?? '';
        $s = $multiline ? preg_replace("/\n{3,}/", "\n\n", $s) : $s;
        $s = trim($s);

        if ($s === '') {
            if (empty($f['optional'])) {
                $errors[$path] = "$label is required.";
                return '';
            }
            return null;
        }
        if (preg_match('/[<>]/', $s)) {
            $errors[$path] = 'The characters < and > are not allowed (no HTML or code).';
        } elseif (mb_strlen($s) > ($f['max'] ?? 255)) {
            $errors[$path] = "$label is too long (max {$f['max']} characters).";
        } elseif (! empty($f['pattern']) && ! preg_match($f['pattern'], $s)) {
            $errors[$path] = $f['pattern_hint'] ?? "$label is not in the right format.";
        }
        return $s;
    }

    public static function isSafeLink(string $s): bool
    {
        if (preg_match('/^#[a-z][a-z0-9-]{0,40}$/', $s)) return true;
        if (preg_match('/^tel:\+?[0-9]{6,15}$/', $s)) return true;
        if (preg_match('/^mailto:[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$/', $s)) return true;
        if (str_starts_with($s, 'https://') && filter_var($s, FILTER_VALIDATE_URL)
            && ! preg_match('/[\s"\'<>`\\\\]/', $s)) {
            $host = parse_url($s, PHP_URL_HOST);
            return is_string($host) && str_contains($host, '.');
        }
        return false;
    }

    private function scalarString(mixed $v): string
    {
        return is_scalar($v) ? (string) $v : '';
    }

    private function bool(mixed $v): bool
    {
        return filter_var($v, FILTER_VALIDATE_BOOLEAN);
    }

    private function mediaPaths(): array
    {
        return $this->mediaPaths ??= array_flip(Media::pluck('path')->all());
    }
}
