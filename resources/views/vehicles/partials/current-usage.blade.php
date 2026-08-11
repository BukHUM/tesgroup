@php
    /** @var array{
     *   status: string,
     *   transaction_count: int,
     *   drivers: list<array{id: int, name: string}>,
     *   routes: list<string>,
     *   hospitals: list<string>,
     *   refs: list<string>,
     *   checked_in: bool,
     *   checked_in_by: ?string
     * }|null $usage */
    $usage = $usage ?? null;
@endphp

@if(! $usage || ($usage['status'] ?? 'free') === 'free')
    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
        ว่างวันนี้
    </span>
    <p class="mt-1 text-[11px] leading-snug text-gray-500">ยังไม่ถูกผูกกับรายการเก็บขนวันนี้</p>
@else
    <span class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-800 ring-1 ring-inset ring-amber-600/20">
        ถูกผูกใช้งาน
    </span>
    <ul class="mt-1.5 space-y-0.5 text-[11px] leading-snug text-gray-700">
        @if(($usage['transaction_count'] ?? 0) > 0)
            <li>
                <span class="text-gray-500">รายการวันนี้:</span>
                <span class="font-medium">{{ $usage['transaction_count'] }} รายการ</span>
                @if(! empty($usage['refs']))
                    <span class="text-gray-500">({{ implode(', ', array_slice($usage['refs'], 0, 2)) }}@if(count($usage['refs']) > 2)…@endif)</span>
                @endif
            </li>
        @endif
        @if(! empty($usage['drivers']))
            <li>
                <span class="text-gray-500">คนขับ:</span>
                <span class="font-medium">{{ collect($usage['drivers'])->pluck('name')->implode(', ') }}</span>
            </li>
        @endif
        @if(! empty($usage['routes']))
            <li>
                <span class="text-gray-500">สายงานในรายการ:</span>
                <span class="font-medium">{{ implode(', ', $usage['routes']) }}</span>
            </li>
        @endif
        @if(! empty($usage['hospitals']))
            <li>
                <span class="text-gray-500">รพ.:</span>
                {{ implode(', ', array_slice($usage['hospitals'], 0, 2)) }}@if(count($usage['hospitals']) > 2)…@endif
            </li>
        @endif
        @if(! empty($usage['checked_in']))
            <li>
                <span class="text-gray-500">สแกนเข้าแอป:</span>
                <span class="font-medium">{{ $usage['checked_in_by'] ?? 'ทีมสนาม' }}</span>
                <span class="text-gray-500">(ยังไม่สแกนออก)</span>
            </li>
        @endif
    </ul>
@endif
