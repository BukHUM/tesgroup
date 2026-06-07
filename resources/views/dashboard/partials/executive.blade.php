@php
    $ex = $executive ?? [];
    $exStats = $ex['stats'] ?? $stats ?? [];
    $revenue = $ex['revenue'] ?? [];
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 xl:grid-cols-8 gap-4 mb-8">
    <div class="tes-card bg-white p-5 xl:col-span-2 border border-emerald-100">
        <p class="text-sm text-gray-600 flex items-center gap-1">
            รายได้สุทธิ (บาท)
            <span class="text-gray-400" title="คำนวณจากกฎคิดเงิน + อัตราโรงพยาบาล — งานที่เสร็จในช่วง"><i class="fas fa-info-circle text-xs"></i></span>
        </p>
        <p class="text-2xl font-bold text-emerald-700 tabular-nums">{{ number_format($revenue['net'] ?? 0, 2) }}</p>
        <p class="text-xs text-gray-500 mt-1">
            ก่อนหัก {{ number_format($revenue['gross'] ?? 0, 2) }}
            @if(($revenue['deductions'] ?? 0) > 0)
                · หัก {{ number_format($revenue['deductions'], 2) }}
            @endif
        </p>
    </div>
    <div class="tes-card bg-white p-5">
        <p class="text-sm text-gray-600">หัก CSAT ต่ำ</p>
        <p class="text-2xl font-bold text-amber-600 tabular-nums">{{ number_format($revenue['low_csat_deductions'] ?? 0, 2) }}</p>
    </div>
    <div class="tes-card bg-white p-5">
        <p class="text-sm text-gray-600">งานในช่วง</p>
        <p class="text-2xl font-bold text-gray-900">{{ ($exStats['pending'] ?? 0) + ($exStats['in_progress'] ?? 0) + ($exStats['completed'] ?? 0) }}</p>
    </div>
    <div class="tes-card bg-white p-5">
        <p class="text-sm text-gray-600">เสร็จแล้ว</p>
        <p class="text-2xl font-bold text-success-600">{{ $exStats['completed'] ?? 0 }}</p>
        <p class="text-xs text-gray-500">{{ $exStats['completion_rate'] ?? 0 }}%</p>
    </div>
    <div class="tes-card bg-white p-5">
        <p class="text-sm text-gray-600">น้ำหนัก (กก.)</p>
        <p class="text-2xl font-bold text-gray-900">{{ number_format($exStats['total_weight_completed'] ?? 0) }}</p>
    </div>
    <div class="tes-card bg-white p-5">
        <p class="text-sm text-gray-600">งานค้าง</p>
        <p class="text-2xl font-bold text-error-600">{{ $exStats['overdue'] ?? 0 }}</p>
    </div>
    <div class="tes-card bg-white p-5">
        <p class="text-sm text-gray-600">ลูกค้า (รพ.)</p>
        <p class="text-2xl font-bold text-gray-900">{{ $ex['hospital_count'] ?? 0 }}</p>
    </div>
    <div class="tes-card bg-white p-5">
        <p class="text-sm text-gray-600">CSAT ต่ำ (≤2)</p>
        <p class="text-2xl font-bold text-amber-600">{{ $ex['low_csat_count'] ?? 0 }}</p>
        @if(!empty($ex['satisfaction_url']))
            <a href="{{ $ex['satisfaction_url'] }}" class="text-xs text-primary-600 hover:underline mt-1 inline-block">ดูรายการ</a>
        @endif
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <div class="dashboard-panel bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">รายได้รายวัน (บาท)</h3>
        @if(empty($ex['revenue_trend']) || collect($ex['revenue_trend'])->sum('net') <= 0)
            <p class="text-sm text-gray-500">ยังไม่มีรายได้ในช่วงนี้ — ตรวจสอบอัตราที่หน้าโรงพยาบาลและกฎคิดเงิน</p>
        @else
            <div class="relative h-64">
                <canvas id="executiveRevenueChart"></canvas>
            </div>
        @endif
    </div>

    <div class="dashboard-panel bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">น้ำหนักรายวัน (กก.)</h3>
        @if(empty($ex['weight_trend']))
            <p class="text-sm text-gray-500">ไม่มีข้อมูลในช่วงที่เลือก</p>
        @else
            <div class="relative h-64">
                <canvas id="executiveWeightChart"></canvas>
            </div>
        @endif
    </div>

    <div class="dashboard-panel bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">สถานะงาน</h3>
        <div class="relative h-64">
            <canvas id="transportStatusChart"></canvas>
        </div>
        <div id="transportStatusLegend" class="chart-html-legend mt-4"></div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="dashboard-panel bg-white rounded-lg shadow-sm border border-gray-200">
        <div class="p-5 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">Top โรงพยาบาล (น้ำหนัก)</h3>
        </div>
        <div class="p-5">
            @forelse($ex['top_hospitals'] ?? [] as $row)
                <div class="flex justify-between py-2 border-b border-gray-50 text-sm">
                    <span class="text-gray-800">{{ $row->hospital_name }}</span>
                    <span class="font-medium tabular-nums">{{ number_format($row->total_kg) }} กก.</span>
                </div>
            @empty
                <p class="text-sm text-gray-500">ไม่มีข้อมูล</p>
            @endforelse
        </div>
    </div>

    <div class="dashboard-panel bg-white rounded-lg shadow-sm border border-gray-200">
        <div class="p-5 border-b border-gray-200 flex justify-between items-center">
            <h3 class="text-lg font-semibold text-gray-900">ลูกค้าให้คะแนนต่ำ</h3>
            <span class="text-xs text-gray-500">จากแบบประเมินเท่านั้น</span>
        </div>
        <div class="p-5 space-y-3">
            @forelse($ex['low_csat_rows'] ?? [] as $row)
                <div class="text-sm border-b border-gray-50 pb-2">
                    <p class="font-medium text-gray-900">{{ $row->hospital_name }} — คะแนน {{ $row->score }}/5</p>
                    <p class="text-xs text-gray-500">@date($row->doc_date) · {{ $row->ref_no }}</p>
                </div>
            @empty
                <p class="text-sm text-gray-500">ไม่มีรายการคะแนนต่ำในช่วงนี้</p>
            @endforelse
        </div>
    </div>
</div>
