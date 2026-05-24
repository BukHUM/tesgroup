@extends('layouts.app')

@section('title', 'ข้อมูลระบบ - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="tes-page-header mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">ข้อมูลระบบ</h2>
                <p class="text-gray-600">ข้อมูลเวอร์ชันและสถานะของระบบ TES Group</p>
            </div>
            <div class="flex flex-wrap gap-2 shrink-0">
                <button onclick="refreshSystemInfo()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                    <i class="fas fa-sync-alt mr-2"></i>
                    รีเฟรชข้อมูล
                </button>
                <button onclick="exportSystemInfo()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                    <i class="fas fa-download mr-2"></i>
                    ส่งออกข้อมูล
                </button>
                <a href="{{ route('settings.index') }}" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i>
                    กลับภาพรวม
                </a>
            </div>
        </div>
    </div>

    @include('settings.partials.subnav')

    <!-- System Information Cards -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- PHP & Laravel Information -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                <i class="fas fa-code mr-2 text-blue-600"></i>
                ข้อมูล PHP & Laravel
            </h3>
            <div class="space-y-3">
                <div class="flex justify-between">
                    <span class="text-gray-600">PHP Version:</span>
                    <span class="font-medium text-green-600">{{ $systemInfo['php_version'] }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Laravel Version:</span>
                    <span class="font-medium text-green-600">{{ $systemInfo['laravel_version'] }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Server Software:</span>
                    <span class="font-medium">{{ $systemInfo['server_software'] }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Server OS:</span>
                    <span class="font-medium">{{ $systemInfo['server_os'] }}</span>
                </div>
            </div>
        </div>

        <!-- Application Configuration -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                <i class="fas fa-cog mr-2 text-purple-600"></i>
                การตั้งค่าแอปพลิเคชัน
            </h3>
            <div class="space-y-3">
                <div class="flex justify-between">
                    <span class="text-gray-600">Environment:</span>
                    <span class="font-medium px-2 py-1 rounded-full text-xs {{ $systemInfo['app_env'] === 'production' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                        {{ $systemInfo['app_env'] }}
                    </span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Debug Mode:</span>
                    <span class="font-medium px-2 py-1 rounded-full text-xs {{ $systemInfo['app_debug'] ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800' }}">
                        {{ $systemInfo['app_debug'] ? 'เปิด' : 'ปิด' }}
                    </span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Timezone:</span>
                    <span class="font-medium">{{ $systemInfo['timezone'] }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Locale:</span>
                    <span class="font-medium">{{ $systemInfo['locale'] }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Database & Cache Information -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Database Information -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                <i class="fas fa-database mr-2 text-green-600"></i>
                ข้อมูลฐานข้อมูล
            </h3>
            <div class="space-y-3">
                <div class="flex justify-between">
                    <span class="text-gray-600">Driver:</span>
                    <span class="font-medium">{{ $systemInfo['database_driver'] }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Version:</span>
                    <span class="font-medium">{{ $systemInfo['database_version'] }}</span>
                </div>
            </div>
        </div>

        <!-- Cache & Session Information -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                <i class="fas fa-memory mr-2 text-orange-600"></i>
                Cache & Session
            </h3>
            <div class="space-y-3">
                <div class="flex justify-between">
                    <span class="text-gray-600">Cache Driver:</span>
                    <span class="font-medium">{{ $systemInfo['cache_driver'] }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Session Driver:</span>
                    <span class="font-medium">{{ $systemInfo['session_driver'] }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Queue Driver:</span>
                    <span class="font-medium">{{ $systemInfo['queue_driver'] }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- System Resources -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Memory Information -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                <i class="fas fa-memory mr-2 text-indigo-600"></i>
                ข้อมูลหน่วยความจำ
            </h3>
            <div class="space-y-3">
                <div class="flex justify-between">
                    <span class="text-gray-600">Memory Limit:</span>
                    <span class="font-medium">{{ $systemInfo['memory_limit'] }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Current Usage:</span>
                    <span class="font-medium text-blue-600">{{ $systemInfo['memory_usage']['current'] }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Peak Usage:</span>
                    <span class="font-medium text-red-600">{{ $systemInfo['memory_usage']['peak'] }}</span>
                </div>
            </div>
        </div>

        <!-- Disk Space Information -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                <i class="fas fa-hdd mr-2 text-red-600"></i>
                พื้นที่ดิสก์
            </h3>
            <div class="space-y-3">
                <div class="flex justify-between">
                    <span class="text-gray-600">Total Space:</span>
                    <span class="font-medium">{{ $systemInfo['disk_space']['total'] }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Used Space:</span>
                    <span class="font-medium text-orange-600">{{ $systemInfo['disk_space']['used'] }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Free Space:</span>
                    <span class="font-medium text-green-600">{{ $systemInfo['disk_space']['free'] }}</span>
                </div>
                <div class="mt-4">
                    <div class="flex justify-between text-sm text-gray-600 mb-1">
                        <span>Usage</span>
                        <span>{{ $systemInfo['disk_space']['percentage'] }}%</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2">
                        <div class="bg-gradient-to-r from-green-500 to-red-500 h-2 rounded-full" 
                             style="width: {{ $systemInfo['disk_space']['percentage'] }}%"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- PHP Configuration -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-8">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">
            <i class="fas fa-sliders-h mr-2 text-gray-600"></i>
            การตั้งค่า PHP
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="text-center p-4 bg-gray-50 rounded-lg">
                <div class="text-sm text-gray-600 mb-1">Max Execution Time</div>
                <div class="text-lg font-semibold text-gray-900">{{ $systemInfo['max_execution_time'] }}s</div>
            </div>
            <div class="text-center p-4 bg-gray-50 rounded-lg">
                <div class="text-sm text-gray-600 mb-1">Upload Max Filesize</div>
                <div class="text-lg font-semibold text-gray-900">{{ $systemInfo['upload_max_filesize'] }}</div>
            </div>
            <div class="text-center p-4 bg-gray-50 rounded-lg">
                <div class="text-sm text-gray-600 mb-1">Post Max Size</div>
                <div class="text-lg font-semibold text-gray-900">{{ $systemInfo['post_max_size'] }}</div>
            </div>
            <div class="text-center p-4 bg-gray-50 rounded-lg">
                <div class="text-sm text-gray-600 mb-1">System Uptime</div>
                <div class="text-lg font-semibold text-gray-900">{{ $systemInfo['uptime'] }}</div>
            </div>
        </div>
    </div>

</div>

@push('scripts')
<script>
function refreshSystemInfo() {
    location.reload();
}

function exportSystemInfo() {
    // Create a simple text export of system information
    const systemData = {
        'PHP Version': '{{ $systemInfo["php_version"] }}',
        'Laravel Version': '{{ $systemInfo["laravel_version"] }}',
        'Server Software': '{{ $systemInfo["server_software"] }}',
        'Server OS': '{{ $systemInfo["server_os"] }}',
        'Environment': '{{ $systemInfo["app_env"] }}',
        'Debug Mode': '{{ $systemInfo["app_debug"] ? "เปิด" : "ปิด" }}',
        'Timezone': '{{ $systemInfo["timezone"] }}',
        'Locale': '{{ $systemInfo["locale"] }}',
        'Database Driver': '{{ $systemInfo["database_driver"] }}',
        'Database Version': '{{ $systemInfo["database_version"] }}',
        'Cache Driver': '{{ $systemInfo["cache_driver"] }}',
        'Session Driver': '{{ $systemInfo["session_driver"] }}',
        'Queue Driver': '{{ $systemInfo["queue_driver"] }}',
        'Memory Limit': '{{ $systemInfo["memory_limit"] }}',
        'Current Memory Usage': '{{ $systemInfo["memory_usage"]["current"] }}',
        'Peak Memory Usage': '{{ $systemInfo["memory_usage"]["peak"] }}',
        'Total Disk Space': '{{ $systemInfo["disk_space"]["total"] }}',
        'Used Disk Space': '{{ $systemInfo["disk_space"]["used"] }}',
        'Free Disk Space': '{{ $systemInfo["disk_space"]["free"] }}',
        'Disk Usage Percentage': '{{ $systemInfo["disk_space"]["percentage"] }}%',
        'Max Execution Time': '{{ $systemInfo["max_execution_time"] }}s',
        'Upload Max Filesize': '{{ $systemInfo["upload_max_filesize"] }}',
        'Post Max Size': '{{ $systemInfo["post_max_size"] }}',
        'System Uptime': '{{ $systemInfo["uptime"] }}',
        'Export Date': new Date().toLocaleString('th-TH')
    };

    const dataString = Object.entries(systemData)
        .map(([key, value]) => `${key}: ${value}`)
        .join('\n');

    const blob = new Blob([dataString], { type: 'text/plain' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `system-info-${new Date().toISOString().split('T')[0]}.txt`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.URL.revokeObjectURL(url);
}
</script>
@endpush
@endsection
