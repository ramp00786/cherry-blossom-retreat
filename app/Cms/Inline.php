<?php

namespace App\Cms;

/**
 * Renders admin text safely: everything is HTML-escaped first, then the two
 * markers the admin may use are turned into tags: **bold** and *italic*.
 */
class Inline
{
    public static function render(?string $text): string
    {
        if ($text === null || $text === '') return '';
        $html = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $html = preg_replace('/\*\*(?=\S)(.+?)(?<=\S)\*\*/u', '<strong>$1</strong>', $html);
        $html = preg_replace('/\*(?=\S)(.+?)(?<=\S)\*/u', '<em>$1</em>', $html);
        return preg_replace('/\s*\n\s*/u', ' ', $html);
    }

    /** Plain text: markers removed (for alt texts, meta tags, aria labels). */
    public static function plain(?string $text): string
    {
        return trim(preg_replace(['/\*\*(.+?)\*\*/u', '/\*(.+?)\*/u', '/\s+/u'], ['$1', '$1', ' '], (string) $text));
    }
}
