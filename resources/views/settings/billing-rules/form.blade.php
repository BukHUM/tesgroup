@extends('layouts.app')

@section('title', ($rule->exists ? 'แก้ไข' : 'เพิ่ม').'กฎคิดเงิน - TES Group')

@section('content')
@php
    $isEdit = $rule->exists;
    $conditionRows = old('conditions', $conditions->map(fn ($c) => [
        'id' => $c->id,
        'condition_type' => $c->condition_type,
        'max_score' => $c->params['max_score'] ?? 2,
        'min_kg' => $c->params['min_kg'] ?? '',
        'grace_hours' => $c->params['grace_hours'] ?? '',
        'deduction_amount' => $c->deduction_amount,
        'deduction_percent' => $c->deduction_percent,
        'sort_order' => $c->sort_order,
        'inactive' => $c->inactive,
    ])->values()->all());
@endphp
<div class="p-4 md:p-6 max-w-4xl">
    <div class="mb-4">
        <h2 class="text-xl font-bold text-gray-900">{{ $isEdit ? 'แก้ไขกฎคิดเงิน' : 'เพิ่มกฎคิดเงิน' }}</h2>
    </div>

    <form method="POST" action="{{ $isEdit ? route('hospitals.billing-rules.update', $rule) : route('hospitals.billing-rules.store') }}" class="space-y-6">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ชื่อกฎ <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $rule->name) }}" required
                       class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm @error('name') border-red-500 @enderror">
                @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">ขอบเขต</label>
                    <select name="scope" id="billing-scope" class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                        @foreach($scopeOptions as $key => $label)
                            <option value="{{ $key }}" @selected(old('scope', $rule->scope) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">ลำดับ (น้อย = ก่อน)</label>
                    <input type="number" name="sort_order" value="{{ old('sort_order', $rule->sort_order ?? 100) }}" min="0" max="9999"
                           class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div id="scope-hospital" class="hidden">
                <label class="block text-sm font-medium text-gray-700 mb-1">โรงพยาบาล</label>
                <select name="hospital_id" class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                    <option value="">— เลือก —</option>
                    @foreach($hospitals as $h)
                        <option value="{{ $h->id }}" @selected((int) old('hospital_id', $rule->hospital_id) === (int) $h->id)>{{ $h->hospital_name }}</option>
                    @endforeach
                </select>
            </div>

            <div id="scope-route" class="hidden">
                <label class="block text-sm font-medium text-gray-700 mb-1">สายงาน</label>
                <select name="route_parent_zone_id" class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                    <option value="">— เลือก —</option>
                    @foreach($routes as $route)
                        <option value="{{ $route->id }}" @selected((int) old('route_parent_zone_id', $rule->route_parent_zone_id) === (int) $route->id)>{{ $route->parent_zone_name }}</option>
                    @endforeach
                </select>
            </div>

            <div id="scope-contract" class="hidden">
                <label class="block text-sm font-medium text-gray-700 mb-1">รหัสสัญญา (contract_id)</label>
                <input type="number" name="contract_id" value="{{ old('contract_id', $rule->contract_id) }}"
                       class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">ประเภทอัตรา (override)</label>
                    <select name="rate_type" class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                        <option value="">ใช้จากโรงพยาบาล</option>
                        @foreach($rateTypeOptions as $key => $label)
                            <option value="{{ $key }}" @selected(old('rate_type', $rule->rate_type) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">จำนวนเงิน (override)</label>
                    <input type="number" name="rate_amount" step="0.01" min="0" value="{{ old('rate_amount', $rule->rate_amount) }}"
                           placeholder="ว่าง = ใช้จาก รพ."
                           class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">หมายเหตุ</label>
                <textarea name="note" rows="2" class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm">{{ old('note', $rule->note) }}</textarea>
            </div>

            <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="inactive" value="1" @checked(old('inactive', $rule->inactive)) class="rounded border-gray-300">
                ปิดใช้งานกฎนี้
            </label>
        </div>

        <div class="rounded-lg border border-teal-200 bg-teal-50/50 p-5 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-semibold text-gray-900">เงื่อนไขนำมาคิด / หักเงิน</h3>
                <button type="button" id="add-condition" class="text-sm text-primary-600 hover:underline">+ เพิ่มเงื่อนไข</button>
            </div>
            <div id="conditions-list" class="space-y-3">
                @foreach($conditionRows as $i => $row)
                    @include('settings.billing-rules.partials.condition-row', ['index' => $i, 'row' => $row, 'conditionTypeOptions' => $conditionTypeOptions])
                @endforeach
            </div>
            <p class="mt-3 text-xs text-gray-500">CSAT ต่ำอ่านจากแบบประเมินลูกค้าเท่านั้น (score ≤ กำหนด) — ไม่ใช้ feedback ticket</p>
        </div>

        <div class="flex gap-2">
            <button type="submit" class="rounded-md bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700">บันทึก</button>
            <a href="{{ route('hospitals.billing-rules.index') }}" class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">ยกเลิก</a>
        </div>
    </form>
</div>

<template id="condition-row-template">
    @include('settings.billing-rules.partials.condition-row', ['index' => '__INDEX__', 'row' => [], 'conditionTypeOptions' => $conditionTypeOptions])
</template>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const scopeEl = document.getElementById('billing-scope');
    const panels = {
        hospital: document.getElementById('scope-hospital'),
        route: document.getElementById('scope-route'),
        contract: document.getElementById('scope-contract'),
    };
    function refreshScope() {
        const v = scopeEl.value;
        Object.entries(panels).forEach(([key, el]) => {
            if (el) el.classList.toggle('hidden', v !== key);
        });
    }
    scopeEl.addEventListener('change', refreshScope);
    refreshScope();

    let condIndex = {{ count($conditionRows) }};
    document.getElementById('add-condition')?.addEventListener('click', function () {
        const tpl = document.getElementById('condition-row-template');
        const html = tpl.innerHTML.replace(/__INDEX__/g, String(condIndex++));
        document.getElementById('conditions-list').insertAdjacentHTML('beforeend', html);
    });

    document.getElementById('conditions-list')?.addEventListener('click', function (e) {
        if (e.target.closest('[data-remove-condition]')) {
            e.target.closest('[data-condition-row]')?.remove();
        }
    });
});
</script>
@endsection
