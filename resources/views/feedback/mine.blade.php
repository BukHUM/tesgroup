@extends('layouts.app')

@section('title', 'คำขอของฉัน - TES Group')

@section('content')
<div class="p-6">
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 mb-2">คำขอของฉัน</h2>
            <p class="text-gray-600">ติดตามสถานะคำขอที่คุณส่งมา</p>
        </div>
        <a href="{{ route('feedback.create') }}" class="inline-flex items-center justify-center bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
            <i class="fas fa-plus mr-2"></i>แจ้งใหม่
        </a>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        @if($tickets->isEmpty())
            <div class="p-12 text-center text-gray-500">
                <i class="fas fa-inbox text-4xl mb-4 text-gray-300"></i>
                <p>ยังไม่มีคำขอ</p>
                <a href="{{ route('feedback.create') }}" class="mt-4 inline-block text-blue-600 hover:text-blue-800">ส่งคำขอแรก</a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">#</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">ประเภท</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">หัวข้อ</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">สถานะ</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">วันที่</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach($tickets as $t)
                            <x-list-row :href="route('feedback.show', $t)">
                                <td class="px-4 py-3 text-sm text-gray-900">{{ $t->id }}</td>
                                <td class="px-4 py-3 text-sm">{{ \App\Models\FeedbackTicket::typeLabel($t->type) }}</td>
                                <td class="px-4 py-3 text-sm text-gray-900 max-w-xs truncate">{{ $t->subject }}</td>
                                <td class="px-4 py-3 text-sm">
                                    @php $st = $t->status; @endphp
                                    <span class="inline-flex px-2 py-1 text-xs font-medium rounded-full
                                        @if($st === 'pending') bg-amber-100 text-amber-800
                                        @elseif($st === 'in_progress') bg-blue-100 text-blue-800
                                        @elseif($st === 'resolved') bg-emerald-100 text-emerald-800
                                        @else bg-gray-100 text-gray-800 @endif">
                                        {{ \App\Models\FeedbackTicket::statusLabel($st) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-500 whitespace-nowrap">{{ $t->created_at->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3 text-right tes-list-row-actions">
                                    <a href="{{ route('feedback.show', $t) }}" class="text-primary-600 hover:text-primary-900">ดู</a>
                                </td>
                            </x-list-row>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 border-t border-gray-200">
                {{ $tickets->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
