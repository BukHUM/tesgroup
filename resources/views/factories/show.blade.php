@extends('layouts.app')

@section('title', 'รายละเอียดโรงกำจัดมูลฝอย - TES Group')

@section('content')
<div class="p-6">
    @include('factories.partials.save-success-alert')
    <!-- Page Header -->
    <div class="tes-page-header mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">รายละเอียดโรงกำจัดมูลฝอย</h2>
                <p class="text-gray-600">ข้อมูลรายละเอียดของโรงกำจัดมูลฝอย</p>
            </div>
            <div class="flex space-x-2">
                <a href="{{ route('factories.edit', ['factory' => $factory->id, 'return_to' => route('factories.show', $factory->id)]) }}" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                    <i class="fas fa-edit mr-2"></i>
                    แก้ไข
                </a>
                <a href="{{ route('factories.index') }}" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i>
                    กลับ
                </a>
            </div>
        </div>
    </div>

    <!-- Factory Details -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Information -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">ข้อมูลพื้นฐาน</h3>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">ชื่อย่อ</label>
                            <p class="text-lg font-semibold text-gray-900">{{ $factory->shot_name }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">รหัสโรงงาน</label>
                            <p class="text-lg font-semibold text-gray-900">{{ $factory->factory_code ?? 'ไม่ระบุ' }}</p>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-500 mb-1">ชื่อเต็ม</label>
                            <p class="text-lg font-semibold text-gray-900">{{ $factory->full_name }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">เขตพื้นที่</label>
                            <p class="text-lg font-semibold text-gray-900">{{ $factory->parentZone->parent_zone_name ?? 'ไม่ระบุ' }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">สถานะ</label>
                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full {{ $factory->inactive == 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                {{ $factory->inactive == 0 ? 'ใช้งาน' : 'หยุดใช้งาน' }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Contact Information -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 mt-6">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">ข้อมูลการติดต่อ</h3>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">เบอร์โทรศัพท์</label>
                            <p class="text-lg font-semibold text-gray-900">{{ $factory->phone ?? 'ไม่ระบุ' }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">เบอร์แฟกซ์</label>
                            <p class="text-lg font-semibold text-gray-900">{{ $factory->fax ?? 'ไม่ระบุ' }}</p>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-500 mb-1">ที่อยู่</label>
                            <p class="text-lg font-semibold text-gray-900">{{ $factory->address ?? 'ไม่ระบุ' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Location Information -->
            @if($factory->latitude && $factory->longitude)
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 mt-6">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">ข้อมูลตำแหน่ง</h3>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">ละติจูด</label>
                            <p class="text-lg font-semibold text-gray-900">{{ $factory->latitude }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">ลองจิจูด</label>
                            <p class="text-lg font-semibold text-gray-900">{{ $factory->longitude }}</p>
                        </div>
                    </div>
                    <!-- Map placeholder -->
                    <div class="mt-4">
                        <div class="w-full h-64 bg-gray-100 rounded-lg flex items-center justify-center">
                            <div class="text-center">
                                <i class="fas fa-map-marker-alt text-gray-400 text-3xl mb-2"></i>
                                <p class="text-gray-500">แผนที่ตำแหน่งโรงกำจัดมูลฝอย</p>
                                <p class="text-sm text-gray-400 mt-1">{{ $factory->latitude }}, {{ $factory->longitude }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            <!-- Notes -->
            @if($factory->note)
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 mt-6">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">หมายเหตุ</h3>
                </div>
                <div class="p-6">
                    <p class="text-gray-900">{{ $factory->note }}</p>
                </div>
            </div>
            @endif
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Quick Actions -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">การดำเนินการ</h3>
                </div>
                <div class="p-6 space-y-3">
                    <a href="{{ route('factories.edit', $factory->id) }}" class="w-full bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors flex items-center justify-center">
                        <i class="fas fa-edit mr-2"></i>
                        แก้ไขข้อมูล
                    </a>
                    <form method="POST" action="{{ route('factories.destroy', $factory->id) }}" onsubmit="return confirm('คุณต้องการลบโรงกำจัดมูลฝอยนี้หรือไม่?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition-colors flex items-center justify-center">
                            <i class="fas fa-trash mr-2"></i>
                            ลบข้อมูล
                        </button>
                    </form>
                </div>
            </div>

            <!-- System Information -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">ข้อมูลระบบ</h3>
                </div>
                <div class="p-6 space-y-3">
                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">สร้างเมื่อ</label>
                        <p class="text-sm text-gray-900">@datetime($factory->created_at)</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">อัปเดตล่าสุด</label>
                        <p class="text-sm text-gray-900">@datetime($factory->updated_at)</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">อัปเดตโดย</label>
                        <p class="text-sm text-gray-900">ผู้ใช้ ID: {{ $factory->update_by }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection