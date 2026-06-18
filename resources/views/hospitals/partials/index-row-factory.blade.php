@php
    $factoryDisplay = $factoryDisplayByHospitalId[$hospital->id] ?? null;
    $factoryLabel = trim((string) ($factoryDisplay['label'] ?? ''));
    $sourceLabel = trim((string) ($factoryDisplay['source_label'] ?? ''));
    $hasFactory = $factoryLabel !== '';
@endphp

<div class="min-w-[10rem] max-w-xs">
    @if($hasFactory)
        <div class="flex items-start gap-2">
            <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-emerald-100 text-emerald-700">
                <i class="fas fa-industry text-[10px]"></i>
            </span>
            <div class="min-w-0">
                <div class="text-sm font-medium text-gray-900 leading-snug">{{ $factoryLabel }}</div>
                @if($sourceLabel !== '' && ($factoryDisplay['source'] ?? '') !== 'none')
                    <div class="mt-0.5 text-xs text-gray-500">อ้างอิง: {{ $sourceLabel }}</div>
                @endif
            </div>
        </div>
    @else
        <span class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-900">
            <i class="fas fa-exclamation-circle mr-1"></i>ยังไม่ระบุ
        </span>
    @endif
</div>
