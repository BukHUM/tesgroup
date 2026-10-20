@php
    $fg = 'gap-5';
    $pz = $hospital->parentZone;
    $regionName = '—';
    $routeName = '—';
    if ($pz) {
        $pz->loadMissing(['parentZone', 'thailandProvinces']);
        if ($pz->isRoute()) {
            $regionName = $pz->isAllRegionsRoute()
                ? 'ทุกภูมิภาค'
                : ($pz->parentZone->parent_zone_name ?? '—');
            $routeName = $pz->routeHospitalDisplayLabel();
        } else {
            $regionName = $pz->parent_zone_name;
            $routeName = 'ผูกที่ภูมิภาคโดยตรง (ยังไม่แยกสาย)';
        }
    }
@endphp

@component('partials.show-section', [
    'id' => 'show-general',
    'title' => 'ข้อมูลทั่วไป',
    'icon' => 'fas fa-id-card',
    'accent' => 'primary',
])
    <dl class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2 lg:grid-cols-3">
        <div class="sm:col-span-2 lg:col-span-3">
            <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">ชื่อโรงพยาบาล</dt>
            <dd class="mt-1 text-base font-semibold text-gray-900">{{ $hospital->hospital_name }}</dd>
        </div>
        @component('hospitals.partials.show-detail-field', ['label' => 'สถานะ'])
            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 {{ $hospital->inactive == 0 ? 'bg-emerald-100 text-emerald-800 ring-emerald-200' : 'bg-red-100 text-red-800 ring-red-200' }}">
                {{ $hospital->inactive == 0 ? 'ใช้งาน' : 'ระงับ' }}
            </span>
        @endcomponent
        @component('hospitals.partials.show-detail-field', ['label' => 'เบอร์โทรศัพท์', 'value' => $hospital->tel])
        @endcomponent
        @component('hospitals.partials.show-detail-field', [
            'label' => 'PIN ยืนยันลูกค้า',
            'value' => $hospital->hasCustomerConfirmPin() ? 'ตั้งค่าแล้ว' : 'ยังไม่ตั้ง',
        ])
        @endcomponent
        @component('hospitals.partials.show-detail-field', ['label' => 'อีเมลหลัก', 'value' => $hospital->resolvedPrimaryEmail()])
        @endcomponent
        @php
            $extraEmails = $hospital->relationLoaded('emails')
                ? $hospital->emails->where('inactive', 0)->where('label', '!=', 'primary')
                : $hospital->activeEmails()->where('label', '!=', 'primary')->get();
        @endphp
        @foreach($extraEmails as $row)
            @component('hospitals.partials.show-detail-field', [
                'label' => 'อีเมลเพิ่มเติม ('.$row->label.')',
                'value' => $row->email,
            ])
            @endcomponent
        @endforeach
        @component('hospitals.partials.show-detail-field', ['label' => 'รหัสโรงพยาบาล', 'value' => $hospital->hospital_code, 'mono' => true])
        @endcomponent
        @component('hospitals.partials.show-detail-field', ['label' => 'ประเภทโรงพยาบาล', 'value' => $hospital->resolvedHospitalType(), 'colSpan' => 'sm:col-span-2'])
        @endcomponent
        @component('hospitals.partials.show-detail-field', [
            'label' => 'สถานะการขนย้ายถังเริ่มต้น',
            'value' => filled($hospital->default_tankcar)
                ? \App\Support\TransactionCollectionMode::tankcarOptions()[$hospital->resolvedDefaultTankcar()]
                : '1. ขยะโยน (ไม่ได้กำหนด)',
        ])
        @endcomponent
    </dl>
@endcomponent

@component('partials.show-section', [
    'id' => 'show-zone',
    'title' => 'ภูมิภาคและสายงาน',
    'icon' => 'fas fa-map-marked-alt',
    'accent' => 'amber',
])
    <dl class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2">
        @component('hospitals.partials.show-detail-field', ['label' => 'ภูมิภาค', 'value' => $regionName])
        @endcomponent
        @component('hospitals.partials.show-detail-field', ['label' => 'สายงาน', 'value' => $routeName])
        @endcomponent
    </dl>
@endcomponent

@component('partials.show-section', [
    'id' => 'show-contract',
    'title' => 'สัญญาและเวลาเข้าเก็บขน',
    'icon' => 'fas fa-file-contract',
    'accent' => 'violet',
])
    <dl class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2">
        @component('hospitals.partials.show-detail-field', ['label' => 'วันเริ่มสัญญา'])
            @if($hospital->contract_start_date)
                @date($hospital->contract_start_date)
            @else
                —
            @endif
        @endcomponent
        @component('hospitals.partials.show-detail-field', ['label' => 'วันสิ้นสุดสัญญา'])
            @if($hospital->contract_end_date)
                @date($hospital->contract_end_date)
            @else
                —
            @endif
        @endcomponent
        <div class="sm:col-span-2">
            <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">เอกสารสัญญา</dt>
            <dd class="mt-1 text-sm text-gray-900">
                @if($hospital->contract_document_path)
                    <a href="{{ route('hospitals.contract-document', $hospital) }}" class="inline-flex items-center font-medium text-primary-600 hover:underline">
                        <i class="fas fa-file-download mr-1.5"></i>{{ $hospital->contract_document_original_name ?: 'ดาวน์โหลดเอกสาร' }}
                    </a>
                @else
                    <span class="text-gray-500">ยังไม่มีไฟล์แนบ</span>
                @endif
            </dd>
        </div>
    </dl>

    @include('hospitals.partials.show-collection-schedule', compact('hospital'))
@endcomponent

@include('hospitals.partials.show-billing', compact('hospital'))

@include('hospitals.partials.show-factory-mapping', compact('hospital', 'factoryMapping', 'factoriesById'))
