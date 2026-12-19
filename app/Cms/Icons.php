<?php

namespace App\Cms;

class Icons
{
    /** Inline SVG for an admin UI icon (paths come from config, never from users). */
    public static function ui(string $name, string $class = 'i'): string
    {
        $all = config('cms_icons.ui');
        $paths = $all[$name] ?? $all['info'];
        return '<svg class="' . e($class) . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $paths . '</svg>';
    }
}
