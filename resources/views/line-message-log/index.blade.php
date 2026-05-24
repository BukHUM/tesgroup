@extends('layouts.app')

@section('title', 'ประวัติ LINE — TES Group')

@section('content')
<div class="p-6">
    <div class="tes-page-header mb-8 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 mb-2">ประวัติข้อความ LINE</h2>
            <p class="text-gray-600 text-sm mt-1">ตรวจสอบการส่งแจ้งลูกค้า (departure / near_arrival / completed_survey)</p>
        </div>
        <a href="{{ route('hospitals.index') }}" class="text-sm text-primary-600 hover:underline">
            <i class="fas fa-arrow-left mr-1"></i>กลับโรงพยาบาล
        </a>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 mb-6">
        <form method="GET" action="{{ route('line-message-log.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">โรงพยาบาล</label>
                <select name="hospital_id" class="w-full text-sm border-gray-300 rounded-lg">
                    <option value="">ทั้งหมด</option>
                    @foreach($hospitals as $h)
                        <option value="{{ $h->id }}" @selected(($filters['hospital_id'] ?? '') == $h->id)>{{ $h->hospital_name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">ประเภท</label>
                <select name="message_type" class="w-full text-sm border-gray-300 rounded-lg">
                    <option value="">ทั้งหมด</option>
                    @foreach(['departure','near_arrival','completed_survey','test'] as $t)
                        <option value="{{ $t }}" @selected(($filters['message_type'] ?? '') === $t)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">สถานะ</label>
                <select name="status" class="w-full text-sm border-gray-300 rounded-lg">
                    <option value="">ทั้งหมด</option>
                    @foreach(['sent','failed','skipped'] as $s)
                        <option value="{{ $s }}" @selected(($filters['status'] ?? '') === $s)>{{ $s }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">รายการ (ID)</label>
                <input type="number" name="transaction_id" value="{{ $filters['transaction_id'] ?? '' }}"
                       class="w-full text-sm border-gray-300 rounded-lg" placeholder="transaction id">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2 text-sm bg-primary-600 text-white rounded-lg hover:bg-primary-700">กรอง</button>
                <a href="{{ route('line-message-log.index') }}" class="px-4 py-2 text-sm border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">ล้าง</a>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">เวลา</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">ประเภท</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">สถานะ</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">โรงพยาบาล</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">รายการ</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">ข้อผิดพลาด</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($logs as $log)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 whitespace-nowrap text-gray-700">
                                {{ $log->sent_at?->format('d/m/Y H:i') ?? '—' }}
                            </td>
                            <td class="px-4 py-3"><code class="text-xs">{{ $log->message_type }}</code></td>
                            <td class="px-4 py-3">
                                @php
                                    $badge = match($log->status) {
                                        'sent' => 'bg-green-100 text-green-800',
                                        'failed' => 'bg-red-100 text-red-800',
                                        default => 'bg-gray-100 text-gray-700',
                                    };
                                @endphp
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $badge }}">{{ $log->status }}</span>
                            </td>
                            <td class="px-4 py-3 text-gray-800">{{ $log->hospital->hospital_name ?? '—' }}</td>
                            <td class="px-4 py-3">
                                @if($log->transaction_id)
                                    <a href="{{ route('transactions.show', $log->transaction_id) }}" class="text-primary-600 hover:underline">
                                        {{ $log->transaction->ref_no ?? '#'.$log->transaction_id }}
                                    </a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-red-600 max-w-xs truncate" title="{{ $log->error_message }}">
                                {{ $log->error_message ?? '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-gray-500">ยังไม่มีประวัติการส่ง LINE</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="px-4 py-3 border-t border-gray-200">{{ $logs->links() }}</div>
        @endif
    </div>
</div>
@endsection
