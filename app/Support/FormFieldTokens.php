<?php

namespace App\Support;

/**
 * Shared Tailwind class strings for hospital / transaction forms.
 *
 * @return array{
 *     fc: string,
 *     fl: string,
 *     flSm: string,
 *     fh: string,
 *     fe: string,
 *     fg: string,
 *     flSlot: string,
 *     flInSlot: string,
 *     fStack: string,
 * }
 */
final class FormFieldTokens
{
    public static function vars(): array
    {
        return [
            'fc' => 'w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-base leading-snug text-gray-900 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500',
            'fl' => 'mb-1.5 block text-base font-medium leading-snug text-gray-700',
            'flSm' => 'mb-1.5 block text-sm font-medium leading-snug text-gray-600',
            'fh' => 'text-sm leading-snug text-gray-500',
            'fe' => 'mt-1 text-base text-red-600',
            'fg' => 'gap-4',
            'flSlot' => 'mb-1.5 flex min-h-[2.5rem] flex-col justify-end',
            'flInSlot' => 'block text-base font-medium leading-snug text-gray-700',
            'fStack' => 'space-y-4',
        ];
    }
}
