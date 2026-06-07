@php
    use App\Support\HospitalBillingRateType;

    $fc = $fc ?? 'w-full rounded-md border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500';
    $fl = $fl ?? 'mb-2 block text-sm font-medium text-gray-700';
    $fh = $fh ?? 'mt-2 text-[11px] leading-relaxed text-gray-500';
    $fe = $fe ?? 'mt-1.5 text-sm text-red-600';
    $fg = $fg ?? 'gap-5';
    $hospital = $hospital ?? null;

    $selectedKey = old('billing_rate_type');
    if ($selectedKey === null && $hospital) {
        $selectedKey = HospitalBillingRateType::keyFromLegacyLabel($hospital->payment_type1);
    }
    $selectedKey = $selectedKey ?? '';

    $amountValue = old('billing_rate_amount', $hospital?->billing_rate_amount);
    $capValue = old('billing_monthly_cap_kg', $hospital?->billing_monthly_cap_kg);
    $noteValue = old('billing_note', $hospital?->billing_note);
@endphp

<div class="space-y-6">
    <div class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2">
        <div class="sm:col-span-2">
            <label for="billing_rate_type" class="{{ $fl }}">ประเภทการคิดเงิน</label>
            <select id="billing_rate_type" name="billing_rate_type"
                    class="{{ $fc }} @error('billing_rate_type') border-red-500 @enderror">
                <option value="">— เลือกประเภท —</option>
                @foreach(HospitalBillingRateType::options() as $key => $label)
                    <option value="{{ $key }}" @selected($selectedKey === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <p class="{{ $fh }}">สอดคล้องข้อมูลเดิม TES: เหมาจ่ายล่วงหน้า / ราคาต่อกิโลกรัม / เหมาจ่ายรายเดือน</p>
            @error('billing_rate_type')
                <p class="{{ $fe }}">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="billing_rate_amount" class="{{ $fl }}">
                อัตราคิดเงิน
                <span id="billing-rate-unit-hint" class="font-normal text-gray-500"></span>
            </label>
            <input type="number" id="billing_rate_amount" name="billing_rate_amount"
                   value="{{ $amountValue !== null && $amountValue !== '' ? $amountValue : '' }}"
                   min="0" step="0.01" inputmode="decimal" placeholder="0.00"
                   class="{{ $fc }} @error('billing_rate_amount') border-red-500 @enderror">
            @error('billing_rate_amount')
                <p class="{{ $fe }}">{{ $message }}</p>
            @enderror
        </div>

        <div id="billing-monthly-cap-wrap">
            <label for="billing_monthly_cap_kg" class="{{ $fl }}">โควตาน้ำหนักสูงสุด/เดือน (กก.)</label>
            <input type="number" id="billing_monthly_cap_kg" name="billing_monthly_cap_kg"
                   value="{{ $capValue !== null && $capValue !== '' ? $capValue : '' }}"
                   min="0" step="0.01" inputmode="decimal" placeholder="ไม่จำกัด"
                   class="{{ $fc }} @error('billing_monthly_cap_kg') border-red-500 @enderror">
            <p class="{{ $fh }}">ใช้กับอัตราต่อกิโลกรัม — ถ้าเกินโควตาอาจคิดเพิ่มหรือหักตามสัญญา (ตั้งค่าขั้นสูงภายหลัง)</p>
            @error('billing_monthly_cap_kg')
                <p class="{{ $fe }}">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <label for="billing_note" class="{{ $fl }}">หมายเหตุกฎการคิดเงิน</label>
        <textarea id="billing_note" name="billing_note" rows="3"
                  class="{{ $fc }} @error('billing_note') border-red-500 @enderror"
                  placeholder="เงื่อนไขพิเศษ เช่น ขั้นต่ำต่อเที่ยว, วันตัดรอบบิล">{{ $noteValue }}</textarea>
        @error('billing_note')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div id="billing-formula-hint" class="rounded-lg border border-teal-200 bg-teal-50/80 px-3 py-2.5 text-xs leading-relaxed text-teal-900 hidden">
        <i class="fas fa-calculator mr-1.5"></i>
        <span id="billing-formula-text"></span>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const typeEl = document.getElementById('billing_rate_type');
    const unitHint = document.getElementById('billing-rate-unit-hint');
    const capWrap = document.getElementById('billing-monthly-cap-wrap');
    const formulaHint = document.getElementById('billing-formula-hint');
    const formulaText = document.getElementById('billing-formula-text');
    if (!typeEl) return;

    const unitLabels = {
        per_trip: @json(HospitalBillingRateType::amountUnitLabel(HospitalBillingRateType::PER_TRIP)),
        per_kg: @json(HospitalBillingRateType::amountUnitLabel(HospitalBillingRateType::PER_KG)),
        monthly_flat: @json(HospitalBillingRateType::amountUnitLabel(HospitalBillingRateType::MONTHLY_FLAT)),
    };
    const formulas = {
        per_trip: @json(HospitalBillingRateType::formulaSummary(HospitalBillingRateType::PER_TRIP)),
        per_kg: @json(HospitalBillingRateType::formulaSummary(HospitalBillingRateType::PER_KG)),
        monthly_flat: @json(HospitalBillingRateType::formulaSummary(HospitalBillingRateType::MONTHLY_FLAT)),
    };

    function refreshBillingHints() {
        const key = typeEl.value;
        if (unitHint) {
            unitHint.textContent = unitLabels[key] ? '(' + unitLabels[key] + ')' : '';
        }
        if (capWrap) {
            capWrap.classList.toggle('hidden', key !== 'per_kg');
        }
        if (formulaHint && formulaText) {
            const text = formulas[key];
            if (text) {
                formulaText.textContent = text;
                formulaHint.classList.remove('hidden');
            } else {
                formulaHint.classList.add('hidden');
            }
        }
    }

    typeEl.addEventListener('change', refreshBillingHints);
    refreshBillingHints();
});
</script>
