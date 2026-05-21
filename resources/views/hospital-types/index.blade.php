@extends('layouts.app')

@section('title', 'ประเภทโรงพยาบาล - TES Group')

@section('content')
<div class="p-6">
    <div class="mb-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">ประเภทโรงพยาบาล</h2>
                <p class="text-gray-600">จัดการรายการประเภทสำหรับเลือกในฟอร์มโรงพยาบาล — แก้ชื่อจะอัปเดตโรงพยาบาลที่ใช้อยู่ด้วย</p>
            </div>
            <div class="flex flex-wrap gap-2 sm:justify-end">
                <a href="{{ route('hospitals.index') }}" class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50">
                    <i class="fas fa-hospital mr-2"></i>โรงพยาบาล
                </a>
                <a href="{{ route('hospital-types.create') }}" class="inline-flex items-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-primary-700">
                    <i class="fas fa-plus mr-2"></i>เพิ่มประเภท
                </a>
            </div>
        </div>
    </div>

    <div class="mb-6 rounded-lg border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-900">
        <p class="font-medium"><i class="fas fa-info-circle mr-1"></i> การลบ</p>
        <p class="mt-1">กดลบครั้งแรก = หยุดใช้งาน (ไม่แสดงใน dropdown) · กดลบซ้ำ = ลบถาวรได้เฉพาะประเภทที่ไม่มีโรงพยาบาลอ้างอิง</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
            <p class="text-sm font-medium text-gray-600">ทั้งหมด</p>
            <p class="text-2xl font-bold text-gray-900">{{ $stats['total'] ?? 0 }}</p>
        </div>
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
            <p class="text-sm font-medium text-gray-600">ใช้งาน</p>
            <p class="text-2xl font-bold text-green-700">{{ $stats['active'] ?? 0 }}</p>
        </div>
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
            <p class="text-sm font-medium text-gray-600">หยุดใช้งาน</p>
            <p class="text-2xl font-bold text-red-700">{{ $stats['inactive'] ?? 0 }}</p>
        </div>
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
            <p class="text-sm font-medium text-gray-600">เพิ่มใหม่ (เดือนนี้)</p>
            <p class="text-2xl font-bold text-primary-700">{{ $stats['new'] ?? 0 }}</p>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
        <form method="GET" action="{{ route('hospital-types.index') }}">
            <div class="flex flex-col xl:flex-row gap-4 items-end">
                <div class="flex-1 w-full">
                    <label class="block text-sm font-medium text-gray-700 mb-1">ค้นหา</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-search text-gray-400"></i>
                        </div>
                        <input type="text" name="search" value="{{ request('search') }}"
                               placeholder="ค้นหาชื่อประเภท..."
                               class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-primary-500 focus:border-primary-500">
                    </div>
                </div>
                <div class="w-full sm:w-auto">
                    <label class="block text-sm font-medium text-gray-700 mb-1">สถานะ</label>
                    <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-primary-500">
                        <option value="">ทุกสถานะ</option>
                        <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>ใช้งาน</option>
                        <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>หยุดใช้งาน</option>
                    </select>
                </div>
                <div class="flex gap-2 w-full xl:w-auto">
                    <button type="submit" class="flex-1 sm:flex-none px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">
                        <i class="fas fa-search mr-2"></i>ค้นหา
                    </button>
                    <a href="{{ route('hospital-types.index') }}" class="flex-1 sm:flex-none px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 text-center">
                        <i class="fas fa-times mr-2"></i>ล้าง
                    </a>
                </div>
            </div>
        </form>
    </div>

    @if(session('success'))
        <div class="mb-6 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <i class="fas fa-exclamation-circle mr-2"></i>{{ session('error') }}
        </div>
    @endif

    <div class="bg-white rounded-lg shadow-sm border border-gray-200">
        <x-list-index-toolbar
            title="รายการประเภทโรงพยาบาล"
            :index-route="route('hospital-types.index')"
            :export-route="null"
            :filter-keys="['search', 'status']"
            :default-per-page="20"
        />
        <x-list-bulk-bar :bulk-url="route('hospital-types.bulk-action')" prefix="hospitalType" />
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-center w-12">
                            <input type="checkbox" id="selectAllHospitalTypes" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500" title="เลือกทั้งหมดในหน้านี้">
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ชื่อประเภท</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">โรงพยาบาลที่ใช้</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สถานะ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">อัปเดตล่าสุด</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">การดำเนินการ</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($hospitalTypes as $hospitalType)
                    <x-list-row :href="route('hospital-types.show', $hospitalType)">
                        <td class="px-4 py-4 text-center align-middle">
                            <input type="checkbox" class="hospitalType-bulk-checkbox rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                                   value="{{ $hospitalType->id }}" data-inactive="{{ $hospitalType->inactive }}">
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="w-10 h-10 bg-pink-100 rounded-lg flex items-center justify-center mr-3">
                                    <i class="fas fa-hospital text-pink-600"></i>
                                </div>
                                <div>
                                    <div class="text-sm font-medium text-gray-900">{{ $hospitalType->type_name }}</div>
                                    <div class="text-sm text-gray-500">ID: {{ $hospitalType->id }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="text-sm text-gray-900">{{ $hospitalType->hospitals_count }}</span>
                            <span class="text-sm text-gray-500"> แห่ง</span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $hospitalType->inactive == 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                {{ $hospitalType->status_text }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">@datetime($hospitalType->updated_at)</div>
                            <div class="text-sm text-gray-500">โดย: {{ $hospitalType->updater->name ?? 'ไม่ระบุ' }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="tes-list-row-actions flex space-x-2">
                                <a href="{{ route('hospital-types.edit', $hospitalType) }}" class="text-success-600 hover:text-success-900">แก้ไข</a>
                                <button type="button"
                                    onclick="event.stopPropagation(); submitListDelete({ url: '{{ route('hospital-types.destroy', $hospitalType) }}', confirmText: {{ $hospitalType->inactive == 0 ? "'ระงับประเภทนี้หรือไม่? (กดลบอีกครั้งเพื่อลบถาวรเมื่อไม่มีโรงพยาบาลใช้)'" : "'ลบประเภทนี้ออกจากระบบถาวรหรือไม่?'" }} })"
                                    class="text-error-600 hover:text-error-900">ลบ</button>
                            </div>
                        </td>
                    </x-list-row>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                            <i class="fas fa-list text-3xl text-gray-300 mb-3"></i>
                            <p class="font-medium text-gray-900 mb-2">ไม่มีข้อมูลประเภท</p>
                            <a href="{{ route('hospital-types.create') }}" class="inline-flex items-center mt-2 rounded-lg bg-primary-600 px-4 py-2 text-sm text-white hover:bg-primary-700">
                                <i class="fas fa-plus mr-2"></i>เพิ่มประเภท
                            </a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-list-pagination :paginator="$hospitalTypes" :query="request()->query()" />
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@include('partials.list-bulk-scripts', [
    'bulkUrl' => route('hospital-types.bulk-action'),
    'prefix' => 'hospitalType',
    'checkboxClass' => 'hospitalType-bulk-checkbox',
    'selectAllId' => 'selectAllHospitalTypes',
])
@endpush
