<?php

namespace App\Support;

/**
 * Minimal sanitizer for teacher-authored rich text cells.
 *
 * Allows a safe formatting subset (paragraphs, headings, lists,
 * bold/italic/underline, links, blockquotes, inline code) and strips
 * everything else, including event-handler attributes and
 * javascript: URLs.
 */
class LessonHtml
{
    public const ALLOWED_TAGS = '<p><br><h1><h2><h3><h4><ul><ol><li><strong><em><b><i><u><a><blockquote><code><hr>';

    public static function clean(?string $html): string
    {
        $html = (string) $html;

        if (trim($html) === '') {
            return '';
        }

        // Native contenteditable controls commonly emit these equivalents.
        // Normalize them so saved editor formatting survives sanitization.
        $html = preg_replace('/<\s*b(\s|>)/i', '<strong$1', $html);
        $html = preg_replace('/<\s*\/\s*b\s*>/i', '</strong>', $html);
        $html = preg_replace('/<\s*i(\s|>)/i', '<em$1', $html);
        $html = preg_replace('/<\s*\/\s*i\s*>/i', '</em>', $html);
        $html = preg_replace('/<\s*div\b[^>]*>/i', '<p>', $html);
        $html = preg_replace('/<\s*\/\s*div\s*>/i', '</p>', $html);

        $html = strip_tags($html, self::ALLOWED_TAGS);

        // Strip event handlers (onclick=, onerror=, ...) incl. unquoted values.
        $html = preg_replace('/\s+on\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);

        // Strip style attributes (CSS-based exfiltration / layout breaking).
        $html = preg_replace('/\s+style\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);

        // Neutralise javascript:/data: URLs in href attributes.
        $html = preg_replace_callback(
            '/href\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i',
            function ($m) {
                $quote = str_starts_with($m[1], '"') ? '"' : (str_starts_with($m[1], "'") ? "'" : '');
                $value = trim($m[1], "\"'");
                if (preg_match('/^\s*(javascript|data|vbscript)\s*:/i', $value)) {
                    return 'href="' . '#blocked' . '"';
                }

                return 'href=' . $quote . e($value) . ($quote ?: '');
            },
            $html
        );

        return $html;
    }
}
