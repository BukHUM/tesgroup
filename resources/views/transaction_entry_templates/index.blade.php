@extends('layouts.app')

@section('title', 'จัดการเทมเพลตบันทึกรายการ - TES Group')

@section('content')
<div class="p-6">
    <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 mb-2">เทมเพลตบันทึกรายการ</h2>
            <p class="text-gray-600">เพิ่ม แก้ไข หรือปิดใช้งานเทมเพลตรอบเก็บและแผนงานที่ใช้ในฟอร์มบันทึกรายการ</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('transactions.index') }}" class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50">
                <i class="fas fa-arrow-left mr-2"></i>กลับรายการ
            </a>
            <a href="{{ route('transaction-entry-templates.create', ['type' => \App\Models\TransactionEntryTemplate::TYPE_SCHEDULE]) }}" class="inline-flex items-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-primary-700">
                <i class="fas fa-plus mr-2"></i>เพิ่มเทมเพลต
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-6 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
        </div>
    @endif

    <div class="mb-4 flex flex-wrap gap-2">
        <a href="{{ route('transaction-entry-templates.index', ['type' => 'all']) }}" class="rounded-lg px-3 py-1.5 text-sm font-medium {{ $type === 'all' ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">ทั้งหมด</a>
        <a href="{{ route('transaction-entry-templates.index', ['type' => \App\Models\TransactionEntryTemplate::TYPE_SCHEDULE]) }}" class="rounded-lg px-3 py-1.5 text-sm font-medium {{ $type === \App\Models\TransactionEntryTemplate::TYPE_SCHEDULE ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">เทมเพลตรอบเก็บ</a>
        <a href="{{ route('transaction-entry-templates.index', ['type' => \App\Models\TransactionEntryTemplate::TYPE_PLAN]) }}" class="rounded-lg px-3 py-1.5 text-sm font-medium {{ $type === \App\Models\TransactionEntryTemplate::TYPE_PLAN ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">เทมเพลตแผนงาน</a>
    </div>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold text-gray-700">ประเภท</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-700">ชื่อที่แสดง</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-700">Code</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-700">plan_group</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-700">plan_id</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-700">ลำดับ</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-700">สถานะ</th>
                        <th class="px-4 py-3 text-right font-semibold text-gray-700">จัดการ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($templates as $row)
                        <x-list-row :href="route('transaction-entry-templates.edit', $row)">
                            <td class="px-4 py-3 text-gray-800">
                                {{ \App\Models\TransactionEntryTemplate::types()[$row->template_type] ?? $row->template_type }}
                            </td>
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $row->label }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ $row->code ?? '—' }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ $row->plan_group ?? '—' }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ $row->plan_id ?? '—' }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ $row->sort_order }}</td>
                            <td class="px-4 py-3">
                                @if($row->inactive)
                                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-800">ปิดใช้งาน</span>
                                @else
                                    <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs text-green-800">ใช้งาน</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap tes-list-row-actions">
                                <a href="{{ route('transaction-entry-templates.edit', $row) }}" class="text-success-600 hover:text-success-900">แก้ไข</a>
                                <form action="{{ route('transaction-entry-templates.destroy', $row) }}" method="POST" class="inline" onsubmit="return confirm('ลบเทมเพลตนี้?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-error-600 hover:text-error-900">ลบ</button>
                                </form>
                            </td>
                        </x-list-row>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-12 text-center text-gray-500">ยังไม่มีข้อมูลเทมเพลต</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($templates->hasPages())
            <div class="border-t border-gray-100 px-4 py-3">{{ $templates->links() }}</div>
        @endif
    </div>
</div>
@endsection
