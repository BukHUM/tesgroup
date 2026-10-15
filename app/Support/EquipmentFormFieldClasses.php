<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Shared Tailwind class tokens for equipment create/edit forms
 * (tanks / scales / printers / inverters / vehicles).
 */
final class EquipmentFormFieldClasses
{
    /**
     * @return array{
     *   fc: string,
     *   fl: string,
     *   fh: string,
     *   fe: string,
     *   fg: string,
     *   fStack: string
     * }
     */
    public static function tokens(): array
    {
        return [
            'fc' => 'w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm transition focus:outline-none focus:ring-2 focus:ring-primary-500/40',
            'fl' => 'mb-2 block text-[11px] font-semibold uppercase tracking-wider text-gray-500',
            'fh' => 'mt-2 text-[11px] leading-relaxed text-gray-500',
            'fe' => 'mt-1.5 text-sm text-red-600',
            'fg' => 'gap-3',
            'fStack' => 'space-y-4',
        ];
    }
}
