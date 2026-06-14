@php
    $pending = (int) ($stats['pending'] ?? $stats['pending_today'] ?? 0);
    $inProgress = (int) ($stats['in_progress'] ?? 0);
    $completed = (int) ($stats['completed'] ?? 0);
    $overdue = (int) ($stats['overdue'] ?? 0);
    $completionRate = (int) ($stats['completion_rate'] ?? 0);
    $vehiclesInOperation = (int) ($stats['vehicles_in_operation'] ?? 0);
    $showVehiclesCard = ! empty($default_dashboard);
    $gridCols = $showVehiclesCard ? 'md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5' : 'md:grid-cols-2 lg:grid-cols-4';
@endphp
<div class="grid grid-cols-1 {{ $gridCols }} gap-6 mb-8">
    <div class="tes-card bg-white p-6 cursor-pointer stats-card" data-filter="pending">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-gray-600">รอดำเนินการ</p>
                <p class="text-2xl font-bold text-gray-900">{{ $pending }}</p>
                <p class="text-xs text-gray-500 mt-1">รายการ</p>
            </div>
            <div class="w-12 h-12 bg-warning-100 rounded-lg flex items-center justify-center">
                <i class="fas fa-clock text-warning-600 text-xl"></i>
            </div>
        </div>
        <div class="mt-4 flex items-center text-sm text-warning-600">
            <i class="fas fa-hourglass-half mr-1"></i>
            <span>ยังไม่เริ่มเดินทาง</span>
        </div>
    </div>

    <div class="tes-card bg-white p-6 cursor-pointer stats-card" data-filter="completed">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-gray-600">เสร็จสิ้น (ศูนย์กำจัด)</p>
                <p class="text-2xl font-bold text-gray-900">{{ $completed }}</p>
                <p class="text-xs text-gray-500 mt-1">รายการ</p>
            </div>
            <div class="w-12 h-12 bg-success-100 rounded-lg flex items-center justify-center">
                <i class="fas fa-check-circle text-success-600 text-xl"></i>
            </div>
        </div>
        <div class="mt-4 flex items-center text-sm text-success-600">
            <i class="fas fa-arrow-up mr-1"></i>
            <span>{{ $completionRate }}% เสร็จสิ้น</span>
        </div>
    </div>

    <div class="tes-card bg-white p-6 cursor-pointer stats-card" data-filter="in_progress">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-gray-600">กำลังดำเนินการ</p>
                <p class="text-2xl font-bold text-gray-900">{{ $inProgress }}</p>
                <p class="text-xs text-gray-500 mt-1">รายการ</p>
            </div>
            <div class="w-12 h-12 bg-info-100 rounded-lg flex items-center justify-center">
                <i class="fas fa-truck text-info-600 text-xl"></i>
            </div>
        </div>
        <div class="mt-4 flex items-center text-sm text-info-600">
            <i class="fas fa-spinner mr-1"></i>
            <span>ขนส่ง / ส่งศูนย์กำจัด</span>
        </div>
    </div>

    <div class="tes-card bg-white p-6 cursor-pointer stats-card" data-filter="overdue">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-gray-600">งานคงค้าง</p>
                <p class="text-2xl font-bold text-gray-900">{{ $overdue }}</p>
                <p class="text-xs text-gray-500 mt-1">รายการ</p>
            </div>
            <div class="w-12 h-12 bg-error-100 rounded-lg flex items-center justify-center">
                <i class="fas fa-exclamation-circle text-error-600 text-xl"></i>
            </div>
        </div>
        <div class="mt-4 flex items-center text-sm text-error-600">
            <i class="fas fa-exclamation-triangle mr-1"></i>
            <span>เกินกำหนดวันเก็บขน</span>
        </div>
    </div>

    @if($showVehiclesCard)
        <div class="tes-card bg-white p-6 cursor-pointer stats-card" data-filter="vehicles_in_operation">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">รถที่กำลังปฏิบัติงาน</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $vehiclesInOperation }}</p>
                    <p class="text-xs text-gray-500 mt-1">คัน</p>
                </div>
                <div class="w-12 h-12 bg-indigo-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-truck-moving text-indigo-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-4 flex items-center text-sm text-indigo-600">
                <i class="fas fa-road mr-1"></i>
                <span>วันนี้ · ยังไม่รับครบทุกจุด</span>
            </div>
        </div>
    @endif
</div>
