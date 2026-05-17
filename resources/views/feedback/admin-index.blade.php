@extends('layouts.app')

@section('title', 'จัดการคำขอ (แอดมิน) - TES Group')

@section('content')
<div class="p-6">
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 mb-2">จัดการคำขอ</h2>
            <p class="text-gray-600">Bug / ขอฟีเจอร์ จากผู้ใช้ทั้งหมด</p>
        </div>
        <form method="get" class="flex items-center gap-2">
            <select name="status" class="border border-gray-300 rounded-lg px-3 py-2 text-sm" onchange="this.form.submit()">
                <option value="">ทุกสถานะ</option>
                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>รอดำเนินการ</option>
                <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>กำลังดำเนินการ</option>
                <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>ปิดแล้ว</option>
            </select>
        </form>
    </div>

    @if(session('success'))
        <div class="mb-4 p-4 bg-green-50 border border-green-200 text-green-800 rounded-lg text-sm">{{ session('success') }}</div>
    @endif

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">#</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">ผู้แจ้ง</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">ประเภท</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">หัวข้อ</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">สถานะ</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">วันที่</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($tickets as $t)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm">{{ $t->id }}</td>
                            <td class="px-4 py-3 text-sm text-gray-900">{{ $t->user?->name ?? $t->user?->uname ?? '-' }}</td>
                            <td class="px-4 py-3 text-sm">{{ \App\Models\FeedbackTicket::typeLabel($t->type) }}</td>
                            <td class="px-4 py-3 text-sm max-w-xs truncate">{{ $t->subject }}</td>
                            <td class="px-4 py-3 text-sm">{{ \App\Models\FeedbackTicket::statusLabel($t->status) }}</td>
                            <td class="px-4 py-3 text-sm text-gray-500 whitespace-nowrap">{{ $t->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3 text-right text-sm space-x-2">
                                <a href="{{ route('feedback.show', $t) }}" class="text-primary-600 hover:text-primary-900">ดู</a>
                                <a href="{{ route('feedback.admin.edit', $t) }}" class="text-success-600 hover:text-success-900">แก้ไข</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center text-gray-500">ไม่มีข้อมูล</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-gray-200">{{ $tickets->links() }}</div>
    </div>
</div>
@endsection
