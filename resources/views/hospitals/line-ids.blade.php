@extends('layouts.app')

@section('title', 'สรุปไลน์ไอดีลูกค้า - TES Group')

@section('content')
<div class="p-6">
    <div class="tes-page-header mb-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">สรุปไลน์ไอดีลูกค้า</h2>
                <p class="text-gray-600">รายการ LINE ที่ผูกกับโรงพยาบาล (แจ้งเตือนและพอร์ทัลลูกค้า)</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('line-message-log.index') }}"
                   class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    <i class="fab fa-line mr-2 text-green-600"></i>
                    ประวัติ LINE
                </a>
                <a href="{{ route('hospitals.index') }}"
                   class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    <i class="fas fa-hospital mr-2 text-pink-500"></i>
                    รายการโรงพยาบาล
                </a>
            </div>
        </div>
    </div>

    @php
        $statLink = function (string $status) {
            return route('hospitals.line-ids', array_filter([
                'search' => $filters['search'] ?? null,
                'hospital_id' => $filters['hospital_id'] ?? null,
                'status' => $status === 'linked' ? null : $status,
            ], fn ($v) => $v !== null && $v !== ''));
        };
        $statCards = [
            ['key' => 'linked', 'label' => 'ผูกโรงพยาบาลแล้ว', 'value' => $stats['linked'], 'icon' => 'fas fa-link', 'tone' => 'emerald'],
            ['key' => 'pending', 'label' => 'รอผูกโรงพยาบาล', 'value' => $stats['pending'], 'icon' => 'fas fa-hourglass-half', 'tone' => 'amber'],
            ['key' => 'all', 'label' => 'ไลน์ไอดีทั้งหมด', 'value' => $stats['total'], 'icon' => 'fab fa-line', 'tone' => 'green'],
        ];
    @endphp

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        @foreach($statCards as $card)
            @php $active = ($filters['status'] ?? 'linked') === $card['key']; @endphp
            <a href="{{ $statLink($card['key']) }}"
               class="rounded-lg border bg-white p-4 shadow-sm transition hover:border-primary-300 {{ $active ? 'ring-2 ring-primary-500 border-primary-300' : 'border-gray-200' }}">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500">{{ $card['label'] }}</p>
                        <p class="mt-1 text-2xl font-semibold text-gray-900">{{ number_format($card['value']) }}</p>
                    </div>
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-gray-50 text-{{ $card['tone'] }}-600">
                        <i class="{{ $card['icon'] }}"></i>
                    </span>
                </div>
            </a>
        @endforeach
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 mb-6">
        <form method="GET" action="{{ route('hospitals.line-ids') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
            <input type="hidden" name="status" value="{{ $filters['status'] }}">
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-gray-600 mb-1">ค้นหา</label>
                <input type="text" name="search" value="{{ $filters['search'] }}"
                       placeholder="ชื่อ LINE, ไลน์ไอดี, โรงพยาบาล..."
                       class="w-full text-sm border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">โรงพยาบาล</label>
                <select name="hospital_id" class="w-full text-sm border-gray-300 rounded-lg">
                    <option value="">ทั้งหมด</option>
                    @foreach($hospitals as $hospital)
                        <option value="{{ $hospital->id }}" @selected(($filters['hospital_id'] ?? null) === (int) $hospital->id)>
                            {{ $hospital->hospital_name }}@if($hospital->hospital_code) ({{ $hospital->hospital_code }})@endif
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2 text-sm bg-primary-600 text-white rounded-lg hover:bg-primary-700">ค้นหา</button>
                <a href="{{ route('hospitals.line-ids') }}" class="px-4 py-2 text-sm border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">ล้าง</a>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">ลูกค้า LINE</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">ไลน์ไอดี</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">ผูกโรงพยาบาล</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($rows as $row)
                        <tr class="hover:bg-gray-50 align-top">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3 min-w-[14rem]">
                                    @include('hospitals.partials.line-profile-avatar', [
                                        'src' => $row['picture_url'] ?? null,
                                        'title' => $row['label'],
                                        'size' => 'h-9 w-9',
                                    ])
                                    <div class="min-w-0">
                                        <p class="font-medium text-gray-900 truncate">{{ $row['display_name'] ?: '—' }}</p>
                                        @if($row['is_pending'])
                                            <span class="inline-flex mt-1 items-center rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-800">รอผูกโรงพยาบาล</span>
                                        @else
                                            <span class="inline-flex mt-1 items-center rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-800">
                                                {{ $row['hospital_count'] }} โรงพยาบาล
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <code class="text-xs text-gray-700 break-all">{{ $row['line_user_id'] }}</code>
                            </td>
                            <td class="px-4 py-3">
                                @if($row['hospitals'] === [])
                                    <p class="text-sm text-gray-500">ยังไม่ได้ผูกโรงพยาบาล — รอผู้ดูแลเลือกจากรายการ LINE รอผูก</p>
                                @else
                                    <ul class="space-y-2">
                                        @foreach($row['hospitals'] as $hospital)
                                            <li class="flex flex-wrap items-center gap-2">
                                                <a href="{{ route('hospitals.show', $hospital['id']) }}"
                                                   class="font-medium text-primary-700 hover:underline">
                                                    {{ $hospital['name'] }}
                                                </a>
                                                @if(!empty($hospital['code']))
                                                    <span class="text-xs text-gray-500">{{ $hospital['code'] }}</span>
                                                @endif
                                                <span class="rounded bg-gray-100 px-1.5 py-0.5 text-[11px] text-gray-700">{{ $hospital['source_label'] }}</span>
                                                @if(($hospital['role_label'] ?? '') !== '' && $hospital['source'] === 'notify')
                                                    <span class="rounded bg-pink-50 px-1.5 py-0.5 text-[11px] text-pink-700">{{ $hospital['role_label'] }}</span>
                                                @endif
                                                @if(! $hospital['is_active'])
                                                    <span class="rounded bg-red-50 px-1.5 py-0.5 text-[11px] text-red-700">ปิดใช้งาน</span>
                                                @endif
                                                @if(!empty($hospital['inactive']))
                                                    <span class="rounded bg-gray-200 px-1.5 py-0.5 text-[11px] text-gray-600">รพ.ระงับ</span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-4 py-12 text-center text-gray-500">
                                <i class="fab fa-line text-3xl text-gray-300 mb-3"></i>
                                <p class="font-medium text-gray-800">ไม่พบไลน์ไอดีตามเงื่อนไข</p>
                                <p class="text-sm mt-1">เมื่อลูกค้าเพิ่มเพื่อน OA และผู้ดูแลผูกกับโรงพยาบาล รายการจะแสดงที่นี่</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($rows->hasPages())
            <div class="border-t border-gray-100 px-4 py-3">
                {{ $rows->links() }}
            </div>
        @endif
    </div>
</div>
@include('hospitals.partials.line-profile-lightbox-init')
@endsection
