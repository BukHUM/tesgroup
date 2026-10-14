<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Picks the active tab from the request, whitelisted against the page's tabs.
 *
 *   $tabs = ['general' => 'ทั่วไป', 'security' => 'ความปลอดภัย', 'integrations' => 'การเชื่อมต่อ'];
 *   $tab  = TabSelection::resolve($tabs, $request->query('tab'));   // unknown → 'general'
 */
final class TabSelection
{
    /** @param array<string, string> $tabs */
    public static function resolve(array $tabs, mixed $requested): string
    {
        return is_string($requested) && array_key_exists($requested, $tabs)
            ? $requested
            : (string) array_key_first($tabs);
    }
}
