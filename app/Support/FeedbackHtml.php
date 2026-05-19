<?php

namespace App\Support;

class FeedbackHtml
{
    private const ALLOWED_TAGS = '<p><br><strong><b><em><i><u><ul><ol><li><a><h2><h3><blockquote><code><pre>';

    public static function sanitize(string $html): string
    {
        $html = strip_tags($html, self::ALLOWED_TAGS);
        $html = preg_replace('/\s+on\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/iu', '', $html) ?? $html;
        $html = preg_replace('/javascript\s*:/iu', '', $html) ?? $html;

        return trim($html);
    }

    public static function plainTextLength(string $html): int
    {
        return mb_strlen(trim(strip_tags($html)));
    }

    public static function display(string $body): string
    {
        if (trim($body) === '') {
            return '';
        }

        if (preg_match('/<[a-z][\s\S]*>/i', $body)) {
            return self::sanitize($body);
        }

        return nl2br(e($body));
    }
}
