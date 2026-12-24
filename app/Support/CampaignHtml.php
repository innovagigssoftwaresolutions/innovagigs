<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * Sanitizes and formats admin-authored email campaign bodies for safe storage,
 * email-client-compatible HTML rendering, and clean plain-text fallbacks.
 */
class CampaignHtml
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'h2', 'h3', 'h4', 'ul', 'ol', 'li',
        'strong', 'em', 'b', 'i', 'u', 'a', 'blockquote', 'hr',
    ];

    private const BLOCK_TAGS = ['p', 'h2', 'h3', 'h4', 'ul', 'ol', 'blockquote', 'div'];

    public static function clean(?string $html): string
    {
        $raw = trim((string) $html);

        if ($raw === '') {
            return '';
        }

        // If the author provided plain text without any HTML tags, wrap paragraphs cleanly.
        if (! self::containsHtmlTags($raw)) {
            return self::plainTextToCleanHtml($raw);
        }

        $doc = self::parseHtml($raw);
        if (! $doc) {
            return self::plainTextToCleanHtml(strip_tags($raw));
        }

        $body = $doc->getElementsByTagName('body')->item(0);
        if (! $body) {
            return '';
        }

        $output = '';
        foreach ($body->childNodes as $child) {
            $output .= self::serializeCleanNode($child);
        }

        $output = trim($output);

        // Strip trailing empty paragraphs commonly left by contenteditable editors.
        $output = preg_replace('/(?:<p>(?:\s|<br\s*\/?>|&nbsp;|\x{00A0})*<\/p>\s*)+$/iu', '', $output) ?? $output;

        return trim($output);
    }

    public static function isEffectivelyEmpty(?string $html): bool
    {
        $text = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[\x{00A0}\s]+/u', ' ', $text) ?? $text;

        return trim($text) === '';
    }

    /**
     * Render sanitized HTML with inline styles compatible with Gmail, Outlook,
     * Apple Mail, and mobile email clients.
     */
    public static function toEmailHtml(?string $html): string
    {
        $clean = self::clean($html);

        if ($clean === '') {
            return '';
        }

        $doc = self::parseHtml($clean);
        if (! $doc) {
            return '<p style="margin:0 0 16px;font-size:15px;line-height:25px;color:#3d4c42;">'.nl2br(e(strip_tags($clean))).'</p>';
        }

        $body = $doc->getElementsByTagName('body')->item(0);
        if (! $body) {
            return '';
        }

        $styleMap = [
            'p' => 'margin:0 0 16px;font-size:15px;line-height:25px;color:#3d4c42;',
            'h2' => 'margin:24px 0 10px;font-size:20px;line-height:28px;font-weight:700;color:#15241b;',
            'h3' => 'margin:20px 0 8px;font-size:17px;line-height:24px;font-weight:700;color:#15241b;',
            'h4' => 'margin:16px 0 8px;font-size:15px;line-height:22px;font-weight:700;color:#15241b;',
            'ul' => 'margin:0 0 16px;padding-left:22px;font-size:15px;line-height:25px;color:#3d4c42;',
            'ol' => 'margin:0 0 16px;padding-left:22px;font-size:15px;line-height:25px;color:#3d4c42;',
            'li' => 'margin:0 0 6px;font-size:15px;line-height:24px;color:#3d4c42;',
            'blockquote' => 'margin:0 0 16px;padding:10px 16px;border-left:3px solid #15803d;background:#f3faf5;color:#15241b;font-size:15px;line-height:24px;',
            'a' => 'color:#15803d;font-weight:600;text-decoration:underline;',
            'strong' => 'font-weight:700;color:#15241b;',
            'hr' => 'border:0;border-top:1px solid #e3eee7;margin:20px 0;',
        ];

        $out = '';
        $bufferedInline = '';

        foreach ($body->childNodes as $child) {
            if ($child instanceof DOMElement && in_array(strtolower($child->tagName), ['p', 'h2', 'h3', 'h4', 'ul', 'ol', 'blockquote', 'hr'], true)) {
                if (trim($bufferedInline) !== '') {
                    $out .= '<p style="'.$styleMap['p'].'">'.$bufferedInline.'</p>';
                    $bufferedInline = '';
                }
                $out .= self::renderStyledNode($child, $styleMap);
            } else {
                $bufferedInline .= self::renderStyledNode($child, $styleMap);
            }
        }

        if (trim($bufferedInline) !== '') {
            $out .= '<p style="'.$styleMap['p'].'">'.$bufferedInline.'</p>';
        }

        return $out;
    }

    public static function toPlainText(?string $html): string
    {
        $clean = self::clean($html);

        if ($clean === '') {
            return '';
        }

        $text = preg_replace('/<a\b[^>]*href="([^"]*)"[^>]*>(.*?)<\/a>/is', '$2 ($1)', $clean) ?? $clean;
        $text = preg_replace('/<\s*li\b[^>]*>/i', "\n- ", $text) ?? $text;
        $text = preg_replace('/<\s*br\s*\/?>/i', "\n", $text) ?? $text;
        $text = preg_replace('/<\/\s*(p|h2|h3|h4|ul|ol|blockquote)\s*>/i', "\n\n", $text) ?? $text;
        $text = preg_replace('/<\s*hr\s*\/?>/i', "\n---\n", $text) ?? $text;
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }

    private static function containsHtmlTags(string $value): bool
    {
        return preg_match('/<\s*(?:p|br|div|h[1-6]|ul|ol|li|strong|em|b|i|u|a|blockquote|hr|span|script|style)\b[^>]*>/i', $value) === 1;
    }

    private static function plainTextToCleanHtml(string $text): string
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", trim($text));
        $paragraphs = preg_split("/\n{2,}/", $normalized) ?: [$normalized];

        $html = '';
        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph === '') {
                continue;
            }
            $html .= '<p>'.nl2br(e($paragraph), false).'</p>';
        }

        return $html;
    }

    private static function parseHtml(string $html): ?DOMDocument
    {
        $doc = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);

        $wrapped = '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>'.$html.'</body></html>';
        $loaded = $doc->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $loaded ? $doc : null;
    }

    private static function serializeCleanNode(DOMNode $node): string
    {
        if ($node instanceof DOMText) {
            return htmlspecialchars($node->wholeText, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        if (! ($node instanceof DOMElement)) {
            return '';
        }

        $tag = strtolower($node->tagName);

        if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'noscript'], true)) {
            return '';
        }

        $childrenHtml = '';
        foreach ($node->childNodes as $child) {
            $childrenHtml .= self::serializeCleanNode($child);
        }

        $tag = match ($tag) {
            'b' => 'strong',
            'i' => 'em',
            'h1' => 'h2',
            'div' => 'p',
            default => $tag,
        };

        if (! in_array($tag, self::ALLOWED_TAGS, true)) {
            return $childrenHtml;
        }

        if ($tag === 'br' || $tag === 'hr') {
            return '<'.$tag.'>';
        }

        if ($tag === 'a') {
            $href = self::sanitizeHref($node->getAttribute('href'));
            if ($href === null) {
                return $childrenHtml;
            }

            return '<a href="'.e($href).'">'.$childrenHtml.'</a>';
        }

        if (in_array($tag, self::BLOCK_TAGS, true) && trim(strip_tags($childrenHtml, '<br>')) === '' && ! str_contains($childrenHtml, '<br>')) {
            return '';
        }

        return '<'.$tag.'>'.$childrenHtml.'</'.$tag.'>';
    }

    private static function renderStyledNode(DOMNode $node, array $styleMap): string
    {
        if ($node instanceof DOMText) {
            return htmlspecialchars($node->wholeText, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        if (! ($node instanceof DOMElement)) {
            return '';
        }

        $tag = strtolower($node->tagName);
        if (! in_array($tag, self::ALLOWED_TAGS, true)) {
            $inner = '';
            foreach ($node->childNodes as $child) {
                $inner .= self::renderStyledNode($child, $styleMap);
            }

            return $inner;
        }

        if ($tag === 'br' || $tag === 'hr') {
            $style = $styleMap[$tag] ?? '';

            return $style !== '' ? '<'.$tag.' style="'.$style.'">' : '<'.$tag.'>';
        }

        $inner = '';
        foreach ($node->childNodes as $child) {
            $inner .= self::renderStyledNode($child, $styleMap);
        }

        $attrs = '';
        if ($tag === 'a') {
            $href = self::sanitizeHref($node->getAttribute('href'));
            if ($href === null) {
                return $inner;
            }
            $attrs = ' href="'.e($href).'" target="_blank" rel="noopener noreferrer"';
        }

        $style = $styleMap[$tag] ?? '';
        if ($style !== '') {
            $attrs .= ' style="'.$style.'"';
        }

        return '<'.$tag.$attrs.'>'.$inner.'</'.$tag.'>';
    }

    public static function sanitizeHref(?string $href): ?string
    {
        $href = trim((string) $href);
        if ($href === '') {
            return null;
        }

        // Remove control characters/whitespace before scheme inspection.
        $normalized = preg_replace('/[\x00-\x20]+/', '', $href) ?? $href;
        if (preg_match('/^(https?:\/\/|mailto:)/i', $normalized) !== 1) {
            return null;
        }

        if (str_starts_with(strtolower($normalized), 'mailto:')) {
            $email = substr($href, 7);
            return filter_var($email, FILTER_VALIDATE_EMAIL) ? 'mailto:'.$email : null;
        }

        return filter_var($href, FILTER_VALIDATE_URL) ? $href : null;
    }
}
