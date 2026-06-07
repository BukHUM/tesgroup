@php
    use App\Support\HospitalBillingRateType;

    $fg = $fg ?? 'gap-5';
    $rateKey = $hospital->billingRateTypeKey();
    $rateLabel = $hospital->billingRateTypeLabel();
    $unitLabel = $hospital->billingAmountUnitLabel();
    $formula = HospitalBillingRateType::formulaSummary($rateKey);
@endphp

@component('partials.show-section', [
    'id' => 'show-billing',
    'title' => 'กฎการคิดเงิน',
    'icon' => 'fas fa-coins',
    'accent' => 'emerald',
])
    @if($rateKey)
        <dl class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2">
            @component('hospitals.partials.show-detail-field', [
                'label' => 'ประเภทการคิดเงิน',
                'value' => $rateLabel,
                'colSpan' => 'sm:col-span-2',
            ])
            @endcomponent

            @component('hospitals.partials.show-detail-field', ['label' => 'อัตราคิดเงิน'])
                @if($hospital->billing_rate_amount !== null && $hospital->billing_rate_amount !== '')
                    {{ number_format((float) $hospital->billing_rate_amount, 2) }}
                    @if($unitLabel)
                        <span class="text-gray-500">{{ $unitLabel }}</span>
                    @endif
                @else
                    <span class="text-amber-700">ยังไม่ระบุจำนวนเงิน</span>
                @endif
            @endcomponent

            @if($rateKey === HospitalBillingRateType::PER_KG)
                @component('hospitals.partials.show-detail-field', ['label' => 'โควตาน้ำหนักสูงสุด/เดือน'])
                    @if($hospital->billing_monthly_cap_kg !== null && $hospital->billing_monthly_cap_kg !== '')
                        {{ number_format((float) $hospital->billing_monthly_cap_kg, 2) }} กก.
                    @else
                        <span class="text-gray-500">ไม่จำกัด</span>
                    @endif
                @endcomponent
            @endif

            @if($formula)
                <div class="sm:col-span-2 rounded-lg border border-emerald-100 bg-emerald-50/60 px-3 py-2.5">
                    <dt class="text-xs font-medium uppercase tracking-wide text-emerald-800">สูตรคำนวณพื้นฐาน</dt>
                    <dd class="mt-1 text-sm text-emerald-900">{{ $formula }}</dd>
                </div>
            @endif

            @if(filled($hospital->billing_note))
                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">หมายเหตุ</dt>
                    <dd class="mt-1 whitespace-pre-wrap rounded-lg border border-gray-100 bg-gray-50/60 px-3 py-2.5 text-sm leading-relaxed text-gray-900">{{ $hospital->billing_note }}</dd>
                </div>
            @endif
        </dl>
    @else
        <p class="text-sm text-gray-500">
            ยังไม่ได้กำหนดประเภทการคิดเงิน
            @if(auth()->user()?->hasWebPermission('hospitals'))
                — <a href="{{ route('hospitals.edit', $hospital) }}#section-billing" class="font-medium text-primary-600 hover:underline">ตั้งค่าในหน้าแก้ไข</a>
            @endif
        </p>
    @endif
@endcomponent
