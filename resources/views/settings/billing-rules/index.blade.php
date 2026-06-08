@extends('layouts.app')

@section('title', 'กฎคิดเงิน - TES Group')

@section('content')
<div class="p-4 md:p-6">
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-xl font-bold text-gray-900">กฎคิดเงิน</h2>
            <p class="text-sm text-gray-600">กำหนดอัตราและเงื่อนไขหักเงิน — ลำดับความสำคัญ: สัญญา &gt; รพ. &gt; สายงาน &gt; ทั้งระบบ</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('hospitals.index') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                <i class="fas fa-arrow-left mr-1.5"></i>โรงพยาบาล
            </a>
            <a href="{{ route('hospitals.billing-rules.create') }}" class="inline-flex items-center rounded-md bg-primary-600 px-3 py-2 text-sm font-medium text-white hover:bg-primary-700">
                <i class="fas fa-plus mr-1.5"></i>เพิ่มกฎ
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif

    <div class="rounded-lg border border-gray-200 bg-white shadow-sm overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-4 py-3 text-left font-semibold text-gray-700">ชื่อกฎ</th>
                    <th class="px-4 py-3 text-left font-semibold text-gray-700">ขอบเขต</th>
                    <th class="px-4 py-3 text-left font-semibold text-gray-700">อัตรา</th>
                    <th class="px-4 py-3 text-left font-semibold text-gray-700">เงื่อนไข</th>
                    <th class="px-4 py-3 text-right font-semibold text-gray-700">จัดการ</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($rules as $rule)
                    @php
                        $scopeLabel = $scopeOptions[$rule->scope] ?? $rule->scope;
                        if ($rule->scope === 'hospital' && $rule->hospital) {
                            $scopeLabel .= ': '.$rule->hospital->hospital_name;
                        } elseif ($rule->scope === 'route' && $rule->routeParentZone) {
                            $scopeLabel .= ': '.$rule->routeParentZone->parent_zone_name;
                        }
                        $rateLabel = $rule->rate_type
                            ? ($rateTypeOptions[$rule->rate_type] ?? $rule->rate_type)
                            : 'ใช้จาก รพ.';
                    @endphp
                    <tr class="{{ $rule->inactive ? 'bg-gray-50 text-gray-500' : '' }}">
                        <td class="px-4 py-3">
                            <p class="font-medium text-gray-900">{{ $rule->name }}</p>
                            <p class="text-xs text-gray-500">ลำดับ {{ $rule->sort_order }}</p>
                        </td>
                        <td class="px-4 py-3">{{ $scopeLabel }}</td>
                        <td class="px-4 py-3">
                            {{ $rateLabel }}
                            @if($rule->rate_amount !== null)
                                <span class="text-gray-500">· {{ number_format((float) $rule->rate_amount, 2) }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @forelse($rule->activeConditions as $cond)
                                <span class="inline-flex rounded bg-gray-100 px-1.5 py-0.5 text-xs text-gray-700 mr-1 mb-1">{{ $cond->typeLabel() }}</span>
                            @empty
                                <span class="text-gray-400">—</span>
                            @endforelse
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <a href="{{ route('hospitals.billing-rules.edit', $rule) }}" class="text-primary-600 hover:underline">แก้ไข</a>
                            <form action="{{ route('hospitals.billing-rules.destroy', $rule) }}" method="POST" class="inline ml-2" onsubmit="return confirm('ลบกฎนี้?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 hover:underline">ลบ</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-gray-500">ยังไม่มีกฎ — รัน seeder หรือเพิ่มกฎใหม่</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <p class="mt-4 text-xs text-gray-500">
        อัตราพื้นฐานต่อโรงพยาบาลตั้งได้ที่หน้ารายละเอียด รพ. (ส่วนกฎการคิดเงิน) — กฎระดับระบบใช้ override หรือเพิ่มเงื่อนไขหักเท่านั้น
    </p>
</div>
@endsection
