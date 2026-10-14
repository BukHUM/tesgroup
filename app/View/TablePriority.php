<?php

declare(strict_types=1);

namespace App\View;

/**
 * Column priority for responsive tables (<x-ui.th> / <x-ui.td>).
 * primary: always visible · secondary: md and up · tertiary: lg and up.
 * Below sm the table is replaced by the "lite" card list (mobile slot of <x-ui.table>).
 */
enum TablePriority: string
{
    case Primary = 'primary';
    case Secondary = 'secondary';
    case Tertiary = 'tertiary';

    public function classes(): string
    {
        return match ($this) {
            self::Primary => '',
            self::Secondary => 'hidden md:table-cell',
            self::Tertiary => 'hidden lg:table-cell',
        };
    }

    public static function classesFor(?string $priority): string
    {
        return (self::tryFrom((string) $priority) ?? self::Primary)->classes();
    }
}
