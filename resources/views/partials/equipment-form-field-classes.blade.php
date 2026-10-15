{{-- Shared field class tokens for tanks / scales / printers / inverters / vehicles forms --}}
@php
    $fc = $fc ?? 'w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm transition focus:outline-none focus:ring-2 focus:ring-primary-500/40';
    $fl = $fl ?? 'mb-2 block text-[11px] font-semibold uppercase tracking-wider text-gray-500';
    $fh = $fh ?? 'mt-2 text-[11px] leading-relaxed text-gray-500';
    $fe = $fe ?? 'mt-1.5 text-sm text-red-600';
    $fg = $fg ?? 'gap-3';
    $fStack = $fStack ?? 'space-y-4';
@endphp
