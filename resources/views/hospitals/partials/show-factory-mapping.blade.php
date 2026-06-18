@php
    $mappingService = app(\App\Services\HospitalFactoryMappingService::class);
    $factoryMapping = $factoryMapping ?? [];
    $factoriesById = $factoriesById ?? collect();
    $formatList = fn (array $ids) => $mappingService->formatFactoryList($ids, $factoriesById);
    $primaryLabel = $mappingService->primarySourceLabel($factoryMapping['primary_source'] ?? 'none');
    $primaryIds = $factoryMapping['primary_factory_ids'] ?? [];
    $primaryText = $formatList($primaryIds);
    $hasPrimary = $primaryIds !== [] && $primaryText !== '—';
@endphp

@component('partials.show-section', [
    'id' => 'show-factory-mapping',
    'title' => 'โรงกำจัดมูลฝอย',
    'icon' => 'fas fa-industry',
    'accent' => 'emerald',
])
    @if($hasPrimary)
        <div class="mb-5 rounded-xl border-2 border-emerald-300 bg-gradient-to-br from-emerald-50 to-white px-5 py-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-800">
                <i class="fas fa-industry mr-1"></i>โรงกำจัดที่ระบบใช้เมื่อสร้างรายการเก็บขน
            </p>
            <p class="mt-2 text-lg font-bold leading-snug text-emerald-950">{{ $primaryText }}</p>
            <p class="mt-2 text-sm text-emerald-800">
                อ้างอิงจาก: <span class="font-medium">{{ $primaryLabel }}</span>
            </p>
        </div>
    @else
        <div class="mb-5 rounded-xl border border-amber-300 bg-amber-50 px-5 py-4 text-amber-950">
            <p class="font-semibold">
                <i class="fas fa-exclamation-triangle mr-1"></i>ยังไม่ระบุโรงกำจัด
            </p>
            <p class="mt-1 text-sm text-amber-900">
                ไม่พบการตั้งค่าในโรงพยาบาล สัญญา แผนขนส่ง ประวัติรายการ หรือสายงาน — กำหนดโรงกำจัดในหน้าแก้ไขโรงพยาบาล
            </p>
        </div>
    @endif

    <details class="group rounded-lg border border-gray-200 bg-gray-50/80">
        <summary class="cursor-pointer list-none px-4 py-3 text-sm font-medium text-gray-700 marker:content-none">
            <span class="inline-flex items-center gap-2">
                <i class="fas fa-chevron-right text-xs text-gray-400 transition group-open:rotate-90"></i>
                ดูแหล่งข้อมูลแต่ละชั้น
            </span>
        </summary>
        <dl class="grid grid-cols-1 gap-4 border-t border-gray-200 px-4 py-4 sm:grid-cols-2">
            @component('hospitals.partials.show-detail-field', [
                'label' => 'โรงกำจัด (ตั้งค่าในโรงพยาบาล)',
                'value' => $formatList($factoryMapping['default_factory_ids'] ?? []),
                'colSpan' => 'sm:col-span-2',
            ])
            @endcomponent
            @component('hospitals.partials.show-detail-field', [
                'label' => 'โรงกำจัด (สัญญา)',
                'value' => $formatList($factoryMapping['contract_factory_ids'] ?? []),
                'colSpan' => 'sm:col-span-2',
            ])
            @endcomponent
            @component('hospitals.partials.show-detail-field', [
                'label' => 'โรงกำจัด (แผนขนส่ง)',
                'value' => $formatList($factoryMapping['plan_factory_ids'] ?? []),
                'colSpan' => 'sm:col-span-2',
            ])
            @endcomponent
            @component('hospitals.partials.show-detail-field', [
                'label' => 'รายการเก็บขนล่าสุด',
                'colSpan' => 'sm:col-span-2',
            ])
                @if(! empty($factoryMapping['latest_transaction']))
                    {{ $formatList([$factoryMapping['latest_transaction']['factory_id']]) }}
                    <span class="text-gray-500">({{ \Carbon\Carbon::parse($factoryMapping['latest_transaction']['doc_date'])->format('d/m/Y') }})</span>
                @else
                    —
                @endif
            @endcomponent
            @component('hospitals.partials.show-detail-field', [
                'label' => 'โรงกำจัดตามสายงาน/ภูมิภาค',
                'value' => $formatList($factoryMapping['route_factory_ids'] ?? []),
                'colSpan' => 'sm:col-span-2',
            ])
            @endcomponent
        </dl>
        <p class="border-t border-gray-200 px-4 py-3 text-xs text-gray-500">
            ลำดับความสำคัญ: ตั้งค่าในโรงพยาบาล → สัญญา → แผนขนส่ง → ประวัติรายการล่าสุด → สายงาน/ภูมิภาค
        </p>
    </details>
@endcomponent
