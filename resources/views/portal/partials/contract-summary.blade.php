@php
    $contract = $contract ?? [];
    $hasContractDocument = $hasContractDocument ?? false;
    $compact = $compact ?? false;
    $badgeClass = match ($contract['contract_status'] ?? '') {
        'expired' => 'portal-contract-badge--expired',
        'expiring' => 'portal-contract-badge--expiring',
        'active' => 'portal-contract-badge--active',
        default => 'portal-contract-badge--neutral',
    };
@endphp
<dl class="grid grid-cols-2 gap-3 text-sm">
    <div>
        <dt class="portal-label mb-0">เริ่มสัญญา</dt>
        <dd class="font-semibold text-gray-900">{{ $contract['contract_start'] ?? '—' }}</dd>
    </div>
    <div>
        <dt class="portal-label mb-0">สิ้นสุดสัญญา</dt>
        <dd class="font-semibold text-gray-900">{{ $contract['contract_end'] ?? '—' }}</dd>
    </div>
</dl>
<span class="portal-contract-badge {{ $badgeClass }}">
    {{ $contract['contract_status_label'] ?? '—' }}
    @if(($contract['days_remaining'] ?? null) !== null && ($contract['contract_status'] ?? '') !== 'expired')
        · เหลือ {{ $contract['days_remaining'] }} วัน
    @endif
</span>
@if($hasContractDocument)
    <a href="{{ route('portal.contract.download') }}" class="mt-3 inline-flex items-center gap-1.5 text-sm font-medium text-primary-600 hover:underline">
        <i class="fas fa-file-pdf"></i> ดาวน์โหลดเอกสารสัญญา
    </a>
@endif
@if(($contract['contract_status'] ?? '') === 'expiring')
    <div class="portal-alert portal-alert--warning mt-3 mb-0 text-xs">
        <i class="fas fa-triangle-exclamation shrink-0"></i>
        <span>สัญญาใกล้หมดอายุ — กรุณาติดต่อ TES เพื่อต่อสัญญา</span>
    </div>
@endif
@if(! $compact)
    <p class="mt-3 text-xs text-gray-500">
        ตารางเก็บขนประจำและเงื่อนไขสัญญาแสดงด้านล่าง — หากมีข้อสงสัยติดต่อ TES Group
    </p>
@endif
