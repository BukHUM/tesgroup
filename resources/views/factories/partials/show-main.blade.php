@php
    $isActive = (int) $factory->inactive === 0;
    $factoryName = filled($factory->full_name)
        ? $factory->full_name
        : ($factory->shot_name ?: 'ไม่ระบุ');
    $regionNames = $factory->regionNamesList();
@endphp

<x-transaction-show-section title="ข้อมูลพื้นฐาน" icon="fa-industry" tone="blue">
    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
        <x-transaction-show-field label="ชื่อโรงกำจัด" icon="fa-building" :col-span="true">
            <p class="text-base font-semibold">{{ $factoryName }}</p>
        </x-transaction-show-field>
        <x-transaction-show-field label="รหัสโรงงาน" icon="fa-hashtag">
            <p class="font-mono font-medium">{{ filled($factory->factory_code) ? $factory->factory_code : 'ไม่ระบุ' }}</p>
        </x-transaction-show-field>
        <x-transaction-show-field label="สถานะ" icon="fa-toggle-on">
            <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 {{ $isActive ? 'bg-emerald-100 text-emerald-800 ring-emerald-200' : 'bg-red-100 text-red-800 ring-red-200' }}">
                <i class="fas {{ $isActive ? 'fa-check-circle' : 'fa-ban' }} text-[10px]"></i>
                {{ $isActive ? 'ใช้งาน' : 'หยุดใช้งาน' }}
            </span>
        </x-transaction-show-field>
        <x-transaction-show-field label="เบอร์โทรศัพท์" icon="fa-phone">
            <p>{{ filled($factory->phone) ? $factory->phone : 'ไม่ระบุ' }}</p>
        </x-transaction-show-field>
        <x-transaction-show-field label="เบอร์แฟกซ์" icon="fa-fax">
            <p>{{ filled($factory->fax) ? $factory->fax : 'ไม่ระบุ' }}</p>
        </x-transaction-show-field>
        <x-transaction-show-field label="ที่อยู่" icon="fa-map-marker-alt" :col-span="true">
            @if(filled($factory->address))
                <p class="whitespace-pre-wrap rounded-lg border border-blue-100 bg-blue-50/50 px-4 py-3 text-sm leading-relaxed">{{ $factory->address }}</p>
            @else
                <p class="text-gray-500">ไม่ระบุ</p>
            @endif
        </x-transaction-show-field>
    </div>
</x-transaction-show-section>

<x-transaction-show-section title="ภูมิภาคและเขตพื้นที่" icon="fa-route" tone="amber">
    <x-transaction-show-field label="ภูมิภาคที่ให้บริการ" icon="fa-map-marked-alt" :col-span="true">
        @if($regionNames !== [])
            <div class="flex flex-wrap gap-2">
                @foreach($regionNames as $name)
                    <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-900 ring-1 ring-amber-200">
                        {{ $name }}
                    </span>
                @endforeach
            </div>
        @else
            <p class="text-gray-500">ไม่ระบุ</p>
        @endif
    </x-transaction-show-field>
</x-transaction-show-section>

<x-transaction-show-section title="หมายเหตุ" icon="fa-sticky-note" tone="indigo">
    @if(filled($factory->note))
        <p class="whitespace-pre-wrap rounded-lg border border-indigo-100 bg-indigo-50/50 px-4 py-3 text-sm leading-relaxed">{{ $factory->note }}</p>
    @else
        <p class="text-sm text-gray-500">ไม่มีหมายเหตุ</p>
    @endif
</x-transaction-show-section>
