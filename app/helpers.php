<?php

use App\Cms\Schema;

if (! function_exists('cms_items')) {
    /** Repeater items without the ones the admin switched off. */
    function cms_items(?array $items): array
    {
        return array_values(array_filter($items ?? [], fn ($i) => is_array($i) && empty($i['_hidden'])));
    }
}

if (! function_exists('cms_visible')) {
    function cms_visible(array $section): bool
    {
        return ($section['_visible'] ?? true) !== false;
    }
}

if (! function_exists('cms_img')) {
    function cms_img(?string $path): string
    {
        return $path ? asset($path) : '';
    }
}

if (! function_exists('cms_link')) {
    /**
     * Safe href + attributes for a saved link. Internal anchors scroll
     * smoothly; external links open in a new tab without window.opener.
     */
    function cms_link(?string $link): string
    {
        $link = (string) $link;
        if ($link === '' || ! Schema::isSafeLink($link)) {
            return 'href="#top" data-scroll';
        }
        $href = e($link);
        if (str_starts_with($link, '#')) return "href=\"$href\" data-scroll";
        if (str_starts_with($link, 'https://')) return "href=\"$href\" target=\"_blank\" rel=\"noopener noreferrer\"";
        return "href=\"$href\"";
    }
}
