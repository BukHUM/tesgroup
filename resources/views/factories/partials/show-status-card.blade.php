@php
    use App\Support\ThaiDateFormatter;

    $isActive = (int) $factory->inactive === 0;
    $statusLabel = $isActive ? 'ใช้งาน' : 'หยุดใช้งาน';
    $statusClass = $isActive
        ? 'bg-emerald-100 text-emerald-800 ring-emerald-200'
        : 'bg-red-100 text-red-800 ring-red-200';
    $borderClass = $isActive ? 'border-l-emerald-500' : 'border-l-red-500';
    $headerClass = $isActive ? 'bg-emerald-50' : 'bg-red-50';
    $iconBg = $isActive ? 'bg-emerald-100' : 'bg-red-100';
    $iconText = $isActive ? 'text-emerald-600' : 'text-red-600';
    $statusIcon = $isActive ? 'fa-check-circle' : 'fa-ban';
    $updaterName = ThaiDateFormatter::userDisplayName($factory->updater);
    $createdAtThai = ThaiDateFormatter::dateTime($factory->created_at);
    $updatedAtThai = ThaiDateFormatter::dateTime($factory->updated_at);
@endphp

<div class="tes-card tes-card-static mb-0 overflow-hidden border border-gray-200 border-l-4 shadow-sm {{ $borderClass }}">
    <div class="flex items-center justify-between gap-2 border-b border-gray-200 px-5 py-3 {{ $headerClass }}">
        <h3 class="flex min-w-0 items-center gap-2 text-sm font-semibold text-gray-900">
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ $iconBg }}">
                <i class="fas fa-industry text-xs {{ $iconText }}"></i>
            </span>
            สถานะโรงกำจัด
        </h3>
        <span class="inline-flex shrink-0 items-center gap-1 rounded-full px-2 py-0.5 text-xs font-semibold ring-1 {{ $statusClass }}">
            <i class="fas {{ $statusIcon }} text-[10px]"></i>
            {{ $statusLabel }}
        </span>
    </div>
    <div class="bg-white p-5">
        <dl class="space-y-3 text-sm">
            @if(filled($factory->factory_code))
                <div class="flex items-start gap-2">
                    <i class="fas fa-hashtag mt-0.5 text-xs text-gray-400"></i>
                    <div>
                        <dt class="text-gray-500">รหัสโรงงาน</dt>
                        <dd class="mt-0.5 font-mono font-medium text-gray-900">{{ $factory->factory_code }}</dd>
                    </div>
                </div>
            @endif
            @if($factory->regionZoneName())
                <div class="flex items-start gap-2">
                    <i class="fas fa-map mt-0.5 text-xs text-gray-400"></i>
                    <div>
                        <dt class="text-gray-500">ภูมิภาค</dt>
                        <dd class="mt-0.5 font-medium text-gray-900">{{ $factory->regionZoneName() }}</dd>
                    </div>
                </div>
            @endif
            <div class="flex items-start gap-2">
                <i class="fas fa-calendar-plus mt-0.5 text-xs text-gray-400"></i>
                <div>
                    <dt class="text-gray-500">สร้างเมื่อ</dt>
                    <dd class="mt-0.5 font-medium text-gray-900">{{ $createdAtThai }}</dd>
                </div>
            </div>
            <div class="flex items-start gap-2">
                <i class="fas fa-clock mt-0.5 text-xs text-gray-400"></i>
                <div>
                    <dt class="text-gray-500">อัปเดตล่าสุด</dt>
                    <dd class="mt-0.5 font-medium text-gray-900">{{ $updatedAtThai }}</dd>
                </div>
            </div>
            <div class="flex items-start gap-2">
                <i class="fas fa-user-edit mt-0.5 text-xs text-gray-400"></i>
                <div>
                    <dt class="text-gray-500">อัปเดตโดย</dt>
                    <dd class="mt-0.5 font-medium text-gray-900">{{ $updaterName }}</dd>
                </div>
            </div>
        </dl>
    </div>
</div>
