@extends('layouts.app')

@section('title', 'รายงานประสิทธิภาพ - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="tes-page-header mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">รายงานประสิทธิภาพ</h2>
                <p class="text-gray-600">การวิเคราะห์ประสิทธิภาพการดำเนินงาน</p>
            </div>
            <div class="flex space-x-3">
                <a href="{{ route('reports.export', ['type' => 'performance', 'start_date' => $startDate, 'end_date' => $endDate, 'hospital_id' => $hospitalId, 'factory_id' => $factoryId]) }}" 
                   class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                    <i class="fas fa-download mr-2"></i>
                    ส่งออก CSV
                </a>
                <a href="{{ route('reports.index') }}" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i>
                    กลับ
                </a>
            </div>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
        <form method="GET" action="{{ route('reports.performance') }}" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label for="start_date" class="block text-sm font-medium text-gray-700 mb-1">วันที่เริ่มต้น</label>
                    <input type="date" id="start_date" name="start_date" value="{{ $startDate }}" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label for="end_date" class="block text-sm font-medium text-gray-700 mb-1">วันที่สิ้นสุด</label>
                    <input type="date" id="end_date" name="end_date" value="{{ $endDate }}" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label for="hospital_id" class="block text-sm font-medium text-gray-700 mb-1">โรงพยาบาล</label>
                    <select id="hospital_id" name="hospital_id" 
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">ทุกโรงพยาบาล</option>
                        @foreach(\App\Models\Hospital::active()->get() as $hospital)
                            <option value="{{ $hospital->id }}" {{ $hospitalId == $hospital->id ? 'selected' : '' }}>
                                {{ $hospital->hospital_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                
                <div>
                    <label for="factory_id" class="block text-sm font-medium text-gray-700 mb-1">โรงงาน</label>
                    <select id="factory_id" name="factory_id" 
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">ทุกโรงงาน</option>
                        @foreach(\App\Models\Factory::active()->get() as $factory)
                            <option value="{{ $factory->id }}" {{ $factoryId == $factory->id ? 'selected' : '' }}>
                                {{ $factory->full_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                
                <div class="flex items-end">
                    <button type="submit" class="w-full bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                        <i class="fas fa-search mr-2"></i>
                        ค้นหา
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Performance Metrics -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">รายการทั้งหมด</p>
                    <p class="text-2xl font-bold text-gray-900">{{ number_format($performanceMetrics['total_transactions']) }}</p>
                </div>
                <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-clipboard-list text-blue-600 text-xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">เสร็จสิ้น</p>
                    <p class="text-2xl font-bold text-gray-900">{{ number_format($performanceMetrics['completed_transactions']) }}</p>
                </div>
                <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-600 text-xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">อัตราความสำเร็จ</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $performanceMetrics['completion_rate'] }}%</p>
                </div>
                <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-chart-line text-purple-600 text-xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">เวลาทำงานเฉลี่ย</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $performanceMetrics['avg_duration_hours'] ? number_format($performanceMetrics['avg_duration_hours'], 1) : 'N/A' }}</p>
                    <p class="text-xs text-gray-500">ชั่วโมง</p>
                </div>
                <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-clock text-yellow-600 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Daily Trends Chart -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-8">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">แนวโน้มรายวัน</h3>
        </div>
        <div class="p-6">
            <div class="relative h-64">
                <canvas id="dailyTrendsChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Hospital Performance -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">ประสิทธิภาพตามโรงพยาบาล</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">โรงพยาบาล</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">รายการทั้งหมด</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">เสร็จสิ้น</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">อัตราความสำเร็จ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">เวลาทำงานเฉลี่ย</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($hospitalPerformance as $stat)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                                    <i class="fas fa-hospital text-blue-600 text-sm"></i>
                                </div>
                                <div class="text-sm font-medium text-gray-900">{{ $stat->hospital_name }}</div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">{{ number_format($stat->total_transactions) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">{{ number_format($stat->completed) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="text-sm text-gray-900 mr-2">{{ $stat->completion_rate }}%</div>
                                <div class="w-16 bg-gray-200 rounded-full h-2">
                                    <div class="bg-green-600 h-2 rounded-full" style="width: {{ $stat->completion_rate }}%"></div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">
                                {{ $stat->avg_duration_minutes ? number_format($stat->avg_duration_minutes / 60, 1) . ' ชม.' : 'N/A' }}
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-6 py-4 text-center text-gray-500">
                            ไม่มีข้อมูลประสิทธิภาพในช่วงเวลาที่กำหนด
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Daily Trends Chart
    const dailyTrendsCtx = document.getElementById('dailyTrendsChart').getContext('2d');
    const dailyTrendsData = @json($dailyTrends);
    
    new Chart(dailyTrendsCtx, {
        type: 'line',
        data: {
            labels: dailyTrendsData.map(item => {
                const date = new Date(item.date);
                return date.toLocaleDateString('th-TH', { month: 'short', day: 'numeric' });
            }),
            datasets: [
                {
                    label: 'รายการทั้งหมด',
                    data: dailyTrendsData.map(item => item.total_transactions),
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    tension: 0.4
                },
                {
                    label: 'เสร็จสิ้น',
                    data: dailyTrendsData.map(item => item.completed),
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    tension: 0.4
                },
                {
                    label: 'กำลังดำเนินการ',
                    data: dailyTrendsData.map(item => item.in_progress),
                    borderColor: '#f59e0b',
                    backgroundColor: 'rgba(245, 158, 11, 0.1)',
                    tension: 0.4
                },
                {
                    label: 'รอการดำเนินการ',
                    data: dailyTrendsData.map(item => item.pending),
                    borderColor: '#ef4444',
                    backgroundColor: 'rgba(239, 68, 68, 0.1)',
                    tension: 0.4
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top'
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
});
</script>
@endpush
