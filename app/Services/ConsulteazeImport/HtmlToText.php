<?php

namespace App\Services\ConsulteazeImport;

/**
 * Turns the source's rich-text HTML into the plain text our ticket and reply views show.
 * Inline images are dropped here; AttachmentImporter keeps them as attachments.
 */
class HtmlToText
{
    public static function convert(?string $html): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", (string) $html);
        $text = preg_replace('/<img\b[^>]*>/i', '', $text);
        $text = preg_replace('/<br\s*\/?>/i', "\n", $text);
        $text = preg_replace('/<li\b[^>]*>/i', '- ', $text);
        $text = preg_replace('/<\/(p|div|li|h[1-6]|tr|blockquote|pre)>/i', "\n", $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\u{00A0}", ' ', $text);
        $text = preg_replace("/[ \t]+\n/", "\n", $text);
        $text = preg_replace("/\n{3,}/", "\n\n", $text);

        return trim($text);
    }
}
