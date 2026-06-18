@php
    /** @var array{source: string, source_label: string, primary_factory_id: ?int, checkin_radius_km: float, factories: list<array{id: int, fac_name: string, latitude: ?string, longitude: ?string, has_coordinates: bool}>} $startWorkFactory */
    $factories = $startWorkFactory['factories'] ?? [];
    $primaryId = (int) ($startWorkFactory['primary_factory_id'] ?? 0);
    $sourceLabel = trim((string) ($startWorkFactory['source_label'] ?? ''));
    $radiusKm = (float) ($startWorkFactory['checkin_radius_km'] ?? 1.0);
    $hasFactories = $factories !== [];
    $hasWorkRoutes = $user->workRoutes->isNotEmpty();
    $showSection = $requiresRoutes || $hasFactories;
@endphp

@if($showSection)
@component('hospitals.partials.form-section', [
    'id' => 'show-start-work-factory',
    'title' => 'เริ่มต้นลงเวลางาน (แอปมือถือ)',
    'icon' => 'fas fa-industry',
    'iconClass' => 'text-emerald-600',
    'tone' => 'default',
])
    <p class="mb-4 text-sm text-gray-600">
        จุดที่พนักงานต้องเช็คอินก่อนเริ่มงานในแอป — ระบบตรวจพิกัด GPS ภายในรัศมี {{ number_format($radiusKm, $radiusKm >= 10 ? 0 : 1) }} กม. จากโรoงกำจัด
    </p>

    @if($hasFactories)
        @if($sourceLabel !== '')
            <p class="mb-3 text-xs font-medium uppercase tracking-wide text-gray-500">
                อ้างอิง
                <span class="ml-1 inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold normal-case text-emerald-800">
                    {{ $sourceLabel }}
                </span>
            </p>
        @endif

        <ul class="divide-y divide-emerald-100/80 rounded-md border border-emerald-100 bg-white">
            @foreach($factories as $factory)
                @php
                    $isPrimary = $primaryId > 0 && (int) $factory['id'] === $primaryId;
                    $hasCoords = (bool) ($factory['has_coordinates'] ?? false);
                @endphp
                <li class="flex items-start gap-3 px-3 py-3 text-sm">
                    <span @class([
                        'mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md',
                        $isPrimary ? 'bg-emerald-600 text-white' : 'bg-emerald-100 text-emerald-700',
                    ])>
                        <i class="fas fa-industry text-[10px]"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-medium text-gray-900">{{ $factory['fac_name'] }}</span>
                            @if($isPrimary)
                                <span class="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-emerald-800">
                                    หลัก
                                </span>
                            @endif
                        </div>
                        <p class="mt-0.5 text-xs text-gray-500">
                            @if($hasCoords)
                                <i class="fas fa-location-dot mr-0.5 text-emerald-600"></i>มีพิกัดในระบบ
                            @else
                                <i class="fas fa-exclamation-triangle mr-0.5 text-amber-600"></i>ยังไม่มีพิกัด — ต้องเพิ่มก่อนเช็คอินได้
                            @endif
                        </p>
                    </div>
                </li>
            @endforeach
        </ul>

        @if(count($factories) > 1)
            <p class="mt-3 text-xs text-gray-500">
                มี {{ number_format(count($factories)) }} โรoงที่เลือกได้ — แอปจะให้เลือกก่อนสแกนเช็คอิน
            </p>
        @endif
    @else
        <div @class([
            'rounded-md border px-4 py-3 text-sm',
            $requiresRoutes ? 'border-amber-300 bg-amber-50 text-amber-900' : 'border-gray-200 bg-gray-50 text-gray-600',
        ])>
            @if($requiresRoutes)
                <p class="font-medium"><i class="fas fa-exclamation-circle mr-1"></i>ยังไม่ระบุจุดเริ่มงาน</p>
                @if($hasWorkRoutes)
                    <p class="mt-1 text-amber-800/90">
                        มีสายงานแล้ว แต่ยังไม่ได้กำหนดโรoงกำจัดในข้อมูลพนักงาน
                        — กำหนดในหน้าแก้ไข หรือสร้างรายการเก็บขนวันนี้ที่ระบุโรoงกำจัดแล้ว
                    </p>
                @else
                    <p class="mt-1 text-amber-800/90">
                        กำหนดสายงานและโรoงกำจัดในหน้าแก้ไขพนักงาน หรือสร้างรายการเก็บขนวันนี้ที่มีโรoงกำจัด
                    </p>
                @endif
                @if($canManage)
                    <div class="mt-2 flex flex-wrap gap-3">
                        <a href="{{ route('users.edit', $user) }}#section-work-routes"
                           class="inline-flex items-center font-medium text-primary-700 hover:text-primary-900">
                            กำหนดสายงาน <i class="fas fa-arrow-right ml-1 text-xs"></i>
                        </a>
                        <a href="{{ route('users.edit', $user) }}#section-start-work-factories"
                           class="inline-flex items-center font-medium text-primary-700 hover:text-primary-900">
                            กำหนดโรoงกำจัด <i class="fas fa-arrow-right ml-1 text-xs"></i>
                        </a>
                    </div>
                @endif
            @else
                <p><i class="fas fa-minus-circle mr-1 text-gray-400"></i>ไม่บังคับสำหรับตำแหน่งนี้</p>
            @endif
        </div>
    @endif
@endcomponent
@endif
