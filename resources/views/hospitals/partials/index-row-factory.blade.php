@php
    $factoryDisplay = $factoryDisplayByHospitalId[$hospital->id] ?? null;
    $factoryNames = $factoryDisplay['labels'] ?? [];
    if ($factoryNames === [] && filled($factoryDisplay['label'] ?? null)) {
        $factoryNames = array_values(array_filter(array_map('trim', preg_split('/\s*;\s*/u', (string) $factoryDisplay['label']) ?: [])));
    }
    $sourceLabel = trim((string) ($factoryDisplay['source_label'] ?? ''));
    $hasFactory = $factoryNames !== [];
    $factoryCount = count($factoryNames);
    $previewLimit = 2;
    $previewNames = array_slice($factoryNames, 0, $previewLimit);
    $hiddenNames = array_slice($factoryNames, $previewLimit);
    $hiddenCount = count($hiddenNames);
@endphp

<div class="min-w-[11rem] max-w-sm">
    @if($hasFactory)
        <div class="flex items-start gap-2">
            <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-emerald-100 text-emerald-700"
                  title="{{ $factoryCount > 1 ? number_format($factoryCount).' โรงกำจัด' : '' }}">
                <i class="fas fa-industry text-[10px]"></i>
            </span>
            <div class="min-w-0 flex-1">
                @if($factoryCount === 1)
                    <div class="text-sm font-medium text-gray-900 leading-snug">{{ $factoryNames[0] }}</div>
                @else
                    <ul class="space-y-1">
                        @foreach($previewNames as $name)
                            <li class="flex items-start gap-1.5 text-sm leading-snug text-gray-900">
                                <span class="mt-1.5 h-1 w-1 shrink-0 rounded-full bg-emerald-500" aria-hidden="true"></span>
                                <span class="min-w-0">{{ $name }}</span>
                            </li>
                        @endforeach
                    </ul>
                    @if($hiddenCount > 0)
                        <details class="group mt-1.5">
                            <summary class="cursor-pointer list-none text-xs font-medium text-primary-600 hover:text-primary-800">
                                <i class="fas fa-chevron-right mr-1 text-[10px] transition-transform group-open:rotate-90" aria-hidden="true"></i>
                                อีก {{ number_format($hiddenCount) }} โรง
                            </summary>
                            <ul class="mt-1.5 space-y-1 border-l-2 border-emerald-100 pl-2.5">
                                @foreach($hiddenNames as $name)
                                    <li class="flex items-start gap-1.5 text-sm leading-snug text-gray-800">
                                        <span class="mt-1.5 h-1 w-1 shrink-0 rounded-full bg-emerald-400" aria-hidden="true"></span>
                                        <span class="min-w-0">{{ $name }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                @endif
                @if($sourceLabel !== '' && ($factoryDisplay['source'] ?? '') !== 'none')
                    <div class="mt-1 text-xs text-gray-500">อ้างอิง: {{ $sourceLabel }}</div>
                @endif
            </div>
        </div>
    @else
        <span class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-900">
            <i class="fas fa-exclamation-circle mr-1"></i>ยังไม่ระบุ
        </span>
    @endif
</div>
