<?php

namespace App\Support;

class SearchHighlight
{
    public static function highlight(?string $text, string $query): ?string
    {
        if ($query === '' || $text === null || $text === '') {
            return $text;
        }

        return preg_replace(
            '/('.preg_quote($query, '/').')/iu',
            '<mark class="bg-yellow-200 px-1 rounded">$1</mark>',
            $text
        ) ?? $text;
    }
}
