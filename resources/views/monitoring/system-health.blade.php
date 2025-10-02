@extends('layouts.app')

@section('title', 'System Health Monitoring - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">
                    <i class="fas fa-heartbeat text-error-600 mr-2"></i>
                    System Health Monitoring
                </h2>
                <p class="text-gray-600">ระบบตรวจสอบและติดตามประสิทธิภาพของระบบ TES Group</p>
            </div>
            <div class="flex items-center space-x-3">
                <span class="px-3 py-1 text-sm font-medium rounded-full bg-green-100 text-green-800" id="last-update">
                    <i class="fas fa-clock mr-1"></i>
                    Last Update: {{ $healthData['timestamp'] ?? 'N/A' }}
                </span>
                <button class="px-4 py-2 text-sm font-medium text-primary-600 bg-primary-50 rounded-lg hover:bg-primary-100 transition-colors" onclick="handleRefresh()" id="refresh-btn">
                    <i class="fas fa-sync-alt mr-2"></i>Refresh
                </button>
            </div>
        </div>
    </div>

    <!-- System Status Overview -->
    <div class="mb-8">
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">System Status</h3>
                    <div class="flex items-center space-x-4">
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium {{ $healthData['status'] === 'healthy' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                            <i class="fas fa-circle mr-2 {{ $healthData['status'] === 'healthy' ? 'text-green-500' : 'text-red-500' }}"></i>
                            {{ ucfirst($healthData['status'] ?? 'Unknown') }}
                        </span>
                        @if(isset($healthData['uptime']))
                        <span class="text-sm text-gray-600">
                            <i class="fas fa-clock mr-1"></i>
                            Uptime: {{ $healthData['uptime'] }}
                        </span>
                        @endif
                    </div>
                </div>
                <div class="w-16 h-16 bg-primary-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-server text-primary-600 text-2xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Performance Metrics -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <!-- Avg Response Time -->
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Avg Response Time</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $performanceMetrics['avg_response_time'] ?? 'N/A' }}</p>
                    <p class="text-xs text-gray-500 mt-1">milliseconds</p>
                </div>
                <div class="w-12 h-12 bg-info-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-clock text-info-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-4 flex items-center text-sm text-info-600">
                <i class="fas fa-tachometer-alt mr-1"></i>
                <span>Performance</span>
            </div>
        </div>

        <!-- Slow Queries -->
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow cursor-pointer" onclick="scrollToSlowQueries()">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Slow Queries</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $performanceMetrics['slow_queries_count'] ?? 0 }}</p>
                    <p class="text-xs text-gray-500 mt-1">queries</p>
                </div>
                <div class="w-12 h-12 bg-warning-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-database text-warning-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-4 flex items-center text-sm text-warning-600">
                <i class="fas fa-exclamation-triangle mr-1"></i>
                <span>Needs Attention</span>
            </div>
            <div class="mt-2">
                <span class="text-xs text-blue-600 hover:text-blue-800 flex items-center">
                    <i class="fas fa-arrow-down mr-1"></i>
                    Click to view details
                </span>
            </div>
        </div>

        <!-- Cache Hit Rate -->
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Cache Hit Rate</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $performanceMetrics['cache_hit_rate'] ?? 'N/A' }}</p>
                    <p class="text-xs text-gray-500 mt-1">efficiency</p>
                </div>
                <div class="w-12 h-12 bg-success-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-memory text-success-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-4 flex items-center text-sm text-success-600">
                <i class="fas fa-check-circle mr-1"></i>
                <span>Optimized</span>
            </div>
        </div>

        <!-- Active Users -->
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Active Users</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $healthData['active_users'] ?? 0 }}</p>
                    <p class="text-xs text-gray-500 mt-1">users</p>
                </div>
                <div class="w-12 h-12 bg-primary-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-users text-primary-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-4 flex items-center text-sm text-primary-600">
                <i class="fas fa-user-check mr-1"></i>
                <span>Currently Online</span>
            </div>
        </div>
    </div>

    <!-- Database Statistics -->
    @if(isset($databaseStats) && !empty($databaseStats))
    <div class="mb-8">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">
                    <i class="fas fa-table text-primary-600 mr-2"></i>
                    Database Statistics
                </h3>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @if(isset($databaseStats['tables']))
                        @foreach($databaseStats['tables'] as $table => $count)
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h4 class="text-sm font-medium text-gray-600 capitalize">{{ str_replace('tb_', '', $table) }}</h4>
                                    <p class="text-xs text-gray-500 mt-1">records</p>
                                </div>
                                <div class="text-2xl font-bold text-primary-600">{{ number_format($count) }}</div>
                            </div>
                        </div>
                        @endforeach
                    @endif
                </div>
                
                <div class="mt-6 pt-6 border-t border-gray-200">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="bg-green-50 p-4 rounded-lg">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h4 class="text-sm font-medium text-gray-600">Recent Transactions (24h)</h4>
                                    <p class="text-xs text-gray-500 mt-1">new records</p>
                                </div>
                                <div class="text-2xl font-bold text-green-600">{{ $databaseStats['recent_transactions'] ?? 0 }}</div>
                            </div>
                        </div>
                        <div class="bg-blue-50 p-4 rounded-lg">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h4 class="text-sm font-medium text-gray-600">Recent Users (24h)</h4>
                                    <p class="text-xs text-gray-500 mt-1">active users</p>
                                </div>
                                <div class="text-2xl font-bold text-blue-600">{{ $databaseStats['recent_users'] ?? 0 }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Performance Trends -->
    <div class="mb-8">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">
                    <i class="fas fa-chart-line text-primary-600 mr-2"></i>
                    Performance Trends (Last 24 Hours)
                </h3>
            </div>
            <div class="p-6">
                <canvas id="performanceChart" width="400" height="200"></canvas>
            </div>
        </div>
    </div>

    <!-- Database Performance -->
    <div class="mb-8">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">
                    <i class="fas fa-database text-primary-600 mr-2"></i>
                    Database Performance
                </h3>
            </div>
            <div class="p-6">
                <div id="database-performance">
                    <div class="text-center py-8">
                        <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-primary-600 mx-auto"></div>
                        <p class="text-gray-500 mt-2">Loading...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Slow & Duplicate Queries Table -->
    <div class="mb-8" id="slow-queries-section">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">
                    <i class="fas fa-exclamation-triangle text-error-600 mr-2"></i>
                    Slow, Locked & Duplicate Queries
                </h3>
                <p class="text-sm text-gray-600 mt-1">Monitor problematic queries that need attention</p>
            </div>
            <div class="p-6">
                <div id="slow-queries-table">
                    <div class="text-center py-8">
                        <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-error-600 mx-auto"></div>
                        <p class="text-gray-500 mt-2">Loading...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- System Resources -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Memory Usage -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">
                    <i class="fas fa-memory text-primary-600 mr-2"></i>
                    Memory Usage
                </h3>
            </div>
            <div class="p-6">
                @if(isset($healthData['memory_usage']) && !isset($healthData['memory_usage']['error']))
                    <div class="space-y-4">
                        <div>
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-sm font-medium text-gray-600">Current Usage</span>
                                <span class="text-sm font-semibold text-gray-900">{{ $healthData['memory_usage']['current'] }}</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2">
                                <div class="bg-primary-600 h-2 rounded-full transition-all duration-300" 
                                     style="width: {{ $healthData['memory_usage']['percentage'] }}%"></div>
                            </div>
                            <div class="text-xs text-gray-500 mt-1">{{ $healthData['memory_usage']['percentage'] }}% used</div>
                        </div>
                        
                        <div class="grid grid-cols-2 gap-4">
                            <div class="bg-gray-50 p-3 rounded-lg">
                                <div class="text-xs text-gray-500 mb-1">Peak Usage</div>
                                <div class="text-sm font-semibold text-gray-900">{{ $healthData['memory_usage']['peak'] }}</div>
                            </div>
                            <div class="bg-gray-50 p-3 rounded-lg">
                                <div class="text-xs text-gray-500 mb-1">Memory Limit</div>
                                <div class="text-sm font-semibold text-gray-900">{{ $healthData['memory_usage']['limit'] }}</div>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="text-center py-8">
                        <i class="fas fa-exclamation-triangle text-warning-500 text-3xl mb-3"></i>
                        <p class="text-gray-600">{{ $healthData['memory_usage']['error'] ?? 'ไม่สามารถเข้าถึงข้อมูลได้' }}</p>
                    </div>
                @endif
            </div>
        </div>

        <!-- Disk Space -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">
                    <i class="fas fa-hdd text-primary-600 mr-2"></i>
                    Disk Space
                </h3>
            </div>
            <div class="p-6">
                @if(isset($healthData['disk_space']) && !isset($healthData['disk_space']['error']))
                    <div class="space-y-4">
                        <div>
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-sm font-medium text-gray-600">Used Space</span>
                                <span class="text-sm font-semibold text-gray-900">{{ $healthData['disk_space']['used'] }}</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2">
                                <div class="bg-success-600 h-2 rounded-full transition-all duration-300" 
                                     style="width: {{ $healthData['disk_space']['percentage'] }}%"></div>
                            </div>
                            <div class="text-xs text-gray-500 mt-1">{{ $healthData['disk_space']['percentage'] }}% used</div>
                        </div>
                        
                        <div class="grid grid-cols-2 gap-4">
                            <div class="bg-gray-50 p-3 rounded-lg">
                                <div class="text-xs text-gray-500 mb-1">Free Space</div>
                                <div class="text-sm font-semibold text-gray-900">{{ $healthData['disk_space']['free'] }}</div>
                            </div>
                            <div class="bg-gray-50 p-3 rounded-lg">
                                <div class="text-xs text-gray-500 mb-1">Total Space</div>
                                <div class="text-sm font-semibold text-gray-900">{{ $healthData['disk_space']['total'] }}</div>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="text-center py-8">
                        <i class="fas fa-exclamation-triangle text-warning-500 text-3xl mb-3"></i>
                        <p class="text-gray-600">{{ $healthData['disk_space']['error'] ?? 'ไม่สามารถเข้าถึงข้อมูลได้' }}</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Database & Cache Status -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Database Status -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">
                    <i class="fas fa-database text-primary-600 mr-2"></i>
                    Database Status
                </h3>
            </div>
            <div class="p-6">
                @if(isset($healthData['database_status']))
                    <div class="space-y-4">
                        <div class="flex justify-between items-center">
                            <span class="text-sm font-medium text-gray-600">Connection Status</span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $healthData['database_status']['status'] === 'connected' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                <i class="fas fa-circle mr-1 {{ $healthData['database_status']['status'] === 'connected' ? 'text-green-500' : 'text-red-500' }}"></i>
                                {{ ucfirst($healthData['database_status']['status']) }}
                            </span>
                        </div>
                        
                        @if(isset($healthData['database_status']['response_time_ms']))
                        <div class="flex justify-between items-center">
                            <span class="text-sm font-medium text-gray-600">Response Time</span>
                            <span class="text-sm font-semibold text-gray-900">{{ $healthData['database_status']['response_time_ms'] }}ms</span>
                        </div>
                        @endif
                        
                        @if(isset($healthData['database_status']['connection_count']))
                        <div class="flex justify-between items-center">
                            <span class="text-sm font-medium text-gray-600">Active Connections</span>
                            <span class="text-sm font-semibold text-gray-900">{{ $healthData['database_status']['connection_count'] }}</span>
                        </div>
                        @endif
                    </div>
                @else
                    <div class="text-center py-8">
                        <i class="fas fa-exclamation-triangle text-warning-500 text-3xl mb-3"></i>
                        <p class="text-gray-600">ไม่สามารถเข้าถึงข้อมูลได้</p>
                    </div>
                @endif
            </div>
        </div>

        <!-- Cache Status -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">
                    <i class="fas fa-memory text-primary-600 mr-2"></i>
                    Cache Status
                </h3>
            </div>
            <div class="p-6">
                @if(isset($healthData['cache_status']))
                    <div class="space-y-4">
                        <div class="flex justify-between items-center">
                            <span class="text-sm font-medium text-gray-600">Cache Status</span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $healthData['cache_status']['status'] === 'working' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                <i class="fas fa-circle mr-1 {{ $healthData['cache_status']['status'] === 'working' ? 'text-green-500' : 'text-red-500' }}"></i>
                                {{ ucfirst($healthData['cache_status']['status']) }}
                            </span>
                        </div>
                        
                        @if(isset($healthData['cache_status']['driver']))
                        <div class="flex justify-between items-center">
                            <span class="text-sm font-medium text-gray-600">Cache Driver</span>
                            <span class="text-sm font-semibold text-gray-900">{{ ucfirst($healthData['cache_status']['driver']) }}</span>
                        </div>
                        @endif
                    </div>
                @else
                    <div class="text-center py-8">
                        <i class="fas fa-exclamation-triangle text-warning-500 text-3xl mb-3"></i>
                        <p class="text-gray-600">ไม่สามารถเข้าถึงข้อมูลได้</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Recent Errors -->
    @if(isset($recentErrors) && !empty($recentErrors))
    <div class="mb-8">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">
                    <i class="fas fa-exclamation-triangle text-error-600 mr-2"></i>
                    Recent Errors
                </h3>
            </div>
            <div class="p-6">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Timestamp</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Level</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Message</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($recentErrors as $error)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $error['timestamp'] }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $error['level'] === 'CRITICAL' ? 'bg-red-100 text-red-800' : ($error['level'] === 'ERROR' ? 'bg-orange-100 text-orange-800' : 'bg-gray-100 text-gray-800') }}">
                                        {{ $error['level'] }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900 max-w-xs truncate" title="{{ $error['message'] }}">
                                    {{ $error['message'] }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- System Information -->
    @if(isset($healthData['uptime']) || isset($healthData['api_calls_last_hour']))
    <div class="mb-8">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">
                    <i class="fas fa-info-circle text-primary-600 mr-2"></i>
                    System Information
                </h3>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @if(isset($healthData['uptime']))
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="text-sm font-medium text-gray-600">System Uptime</h4>
                                <p class="text-xs text-gray-500 mt-1">server uptime</p>
                            </div>
                            <div class="text-lg font-semibold text-gray-900">{{ $healthData['uptime'] }}</div>
                        </div>
                    </div>
                    @endif
                    
                    @if(isset($healthData['api_calls_last_hour']))
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="text-sm font-medium text-gray-600">API Calls (Last Hour)</h4>
                                <p class="text-xs text-gray-500 mt-1">requests</p>
                            </div>
                            <div class="text-lg font-semibold text-gray-900">{{ $healthData['api_calls_last_hour'] ?? 0 }}</div>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @endif
</div>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
// Global variables
let refreshInterval;
let performanceChart;
let chartData = [];

// Initialize Chart.js
function initializeChart() {
    const ctx = document.getElementById('performanceChart').getContext('2d');
    
    performanceChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: [],
            datasets: [
                {
                    label: 'Requests',
                    data: [],
                    borderColor: 'rgb(75, 192, 192)',
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    tension: 0.1
                },
                {
                    label: 'Avg Response Time (ms)',
                    data: [],
                    borderColor: 'rgb(255, 99, 132)',
                    backgroundColor: 'rgba(255, 99, 132, 0.2)',
                    tension: 0.1,
                    yAxisID: 'y1'
                },
                {
                    label: 'Slow Requests',
                    data: [],
                    borderColor: 'rgb(255, 205, 86)',
                    backgroundColor: 'rgba(255, 205, 86, 0.2)',
                    tension: 0.1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    grid: {
                        drawOnChartArea: false,
                    },
                }
            },
            plugins: {
                legend: {
                    position: 'top',
                },
                title: {
                    display: true,
                    text: 'Performance Metrics Over Time'
                }
            }
        }
    });
}

// Load performance chart data
function loadPerformanceChart() {
    fetch('{{ route("system-health.performance-chart") }}')
        .then(response => response.json())
        .then(data => {
            if (data.chart_data) {
                updateChart(data.chart_data);
            }
        })
        .catch(error => {
            console.error('Error loading performance chart:', error);
        });
}

// Update chart with new data
function updateChart(data) {
    const labels = data.map(item => item.hour);
    const requests = data.map(item => item.requests);
    const responseTimes = data.map(item => item.avg_response_time);
    const slowRequests = data.map(item => item.slow_requests);
    
    performanceChart.data.labels = labels;
    performanceChart.data.datasets[0].data = requests;
    performanceChart.data.datasets[1].data = responseTimes;
    performanceChart.data.datasets[2].data = slowRequests;
    performanceChart.update();
}

// Load database performance data
function loadDatabasePerformance() {
    // Load both database performance and slow queries data
    Promise.all([
        fetch('{{ route("system-health.database-performance") }}').then(r => r.json()),
        fetch('{{ route("system-health.slow-queries") }}').then(r => r.json())
    ])
    .then(([dbData, slowData]) => {
        // Merge the data
        const mergedData = {
            ...dbData,
            slow_queries: slowData.slow_count || 0,
            duplicate_queries_details: slowData.duplicate_queries_details || []
        };
        updateDatabasePerformance(mergedData);
    })
    .catch(error => {
        console.error('Error loading database performance:', error);
    });
}

// Update database performance display
function updateDatabasePerformance(data) {
    const container = document.getElementById('database-performance');
    
    let html = `
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Left Column: Stats Cards -->
            <div class="space-y-4">
                <h4 class="text-sm font-medium text-gray-700 mb-3">Performance Statistics</h4>
                
                <div class="grid grid-cols-2 gap-3">
                    <div class="bg-blue-50 p-4 rounded-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-xs text-gray-500 mb-1">Total Queries</div>
                                <div class="text-xl font-bold text-blue-600">${data.total_queries}</div>
                            </div>
                            <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center">
                                <i class="fas fa-database text-blue-600 text-sm"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-warning-50 p-4 rounded-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-xs text-gray-500 mb-1">Slow Queries</div>
                                <div class="text-xl font-bold text-warning-600">${data.slow_queries}</div>
                            </div>
                            <div class="w-8 h-8 bg-warning-100 rounded-full flex items-center justify-center">
                                <i class="fas fa-exclamation-triangle text-warning-600 text-sm"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="grid grid-cols-2 gap-3">
                    <div class="bg-red-50 p-4 rounded-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-xs text-gray-500 mb-1">Duplicate Queries</div>
                                <div class="text-xl font-bold text-red-600">${data.duplicate_queries_details ? data.duplicate_queries_details.length : data.duplicate_queries}</div>
                            </div>
                            <div class="w-8 h-8 bg-red-100 rounded-full flex items-center justify-center">
                                <i class="fas fa-copy text-red-600 text-sm"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-xs text-gray-500 mb-1">Avg Queries/Request</div>
                                <div class="text-xl font-bold text-gray-900">${data.avg_queries_per_request}</div>
                            </div>
                            <div class="w-8 h-8 bg-gray-100 rounded-full flex items-center justify-center">
                                <i class="fas fa-chart-bar text-gray-600 text-sm"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Right Column: Top Tables -->
            <div class="space-y-4">
                <h4 class="text-sm font-medium text-gray-700 mb-3">Top Tables by Query Count</h4>
    `;
    
    if (data.top_tables && Object.keys(data.top_tables).length > 0) {
        html += `
            <div class="space-y-2">
        `;
        
        Object.entries(data.top_tables).slice(0, 5).forEach(([table, count], index) => {
            const isTop3 = index < 3;
            const bgColor = isTop3 ? 'bg-gradient-to-r from-primary-50 to-primary-100' : 'bg-gray-50';
            const textColor = isTop3 ? 'text-primary-800' : 'text-gray-600';
            const iconColor = isTop3 ? 'text-primary-600' : 'text-gray-500';
            
            html += `
                <div class="flex justify-between items-center p-3 ${bgColor} rounded-lg">
                    <div class="flex items-center">
                        <div class="w-6 h-6 bg-white rounded-full flex items-center justify-center mr-3">
                            <span class="text-xs font-semibold ${textColor}">${index + 1}</span>
                        </div>
                        <span class="text-sm ${textColor} font-medium capitalize">${table.replace('tb_', '')}</span>
                    </div>
                    <div class="flex items-center">
                        <span class="text-sm font-bold ${textColor} mr-2">${count}</span>
                        <i class="fas fa-chart-line ${iconColor} text-xs"></i>
                    </div>
                </div>
            `;
        });
        
        html += `
            </div>
        `;
    } else {
        html += `
            <div class="text-center py-8">
                <i class="fas fa-table text-gray-400 text-2xl mb-2"></i>
                <p class="text-sm text-gray-500">No table data available</p>
            </div>
        `;
    }
    
    html += `
            </div>
        </div>
    `;
    
    container.innerHTML = html;
}

// Load slow queries
function loadSlowQueries() {
    fetch('{{ route("system-health.slow-queries") }}')
        .then(response => response.json())
        .then(data => {
            updateSlowQueriesTable(data);
        })
        .catch(error => {
            console.error('Error loading slow queries:', error);
        });
}

// Update slow queries table
function updateSlowQueriesTable(data) {
    const container = document.getElementById('slow-queries-table');
    
    const slowQueries = data.slow_queries || [];
    const lockedQueries = data.locked_queries || [];
    const duplicateQueries = data.duplicate_queries_details || [];
    const totalQueries = slowQueries.length + lockedQueries.length + duplicateQueries.length;
    
    if (totalQueries === 0) {
        container.innerHTML = `
            <div class="text-center py-8">
                <i class="fas fa-check-circle text-green-500 text-3xl mb-3"></i>
                <p class="text-gray-600">No problematic queries found</p>
                <p class="text-sm text-gray-500 mt-1">All queries are performing well!</p>
            </div>
        `;
        return;
    }
    
    let html = `
        <div class="mb-4">
            <div class="flex items-center space-x-4">
                <div class="flex items-center">
                    <div class="w-3 h-3 bg-red-500 rounded-full mr-2"></div>
                    <span class="text-sm text-gray-600">Slow: ${slowQueries.length}</span>
                </div>
                <div class="flex items-center">
                    <div class="w-3 h-3 bg-orange-500 rounded-full mr-2"></div>
                    <span class="text-sm text-gray-600">Locked: ${lockedQueries.length}</span>
                </div>
                <div class="flex items-center">
                    <div class="w-3 h-3 bg-purple-500 rounded-full mr-2"></div>
                    <span class="text-sm text-gray-600">Duplicate: ${duplicateQueries.length}</span>
                </div>
            </div>
        </div>
        
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-20">Type</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-32">Time</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Duration</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-48">User/Host</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Query</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
    `;
    
    // Add slow queries
    slowQueries.slice(0, 3).forEach(query => {
        html += `
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                        Slow
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${query.timestamp}</td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                        ${query.time}ms
                    </span>
                </td>
                <td class="px-6 py-4 text-sm text-gray-900 truncate" title="${query.url}">${query.url}</td>
                <td class="px-6 py-4 text-sm text-gray-900 font-mono break-all" title="${query.sql}">${query.sql}</td>
            </tr>
        `;
    });
    
    // Add locked queries
    lockedQueries.slice(0, 3).forEach(query => {
        const stateInfo = query.state || 'Unknown';
        const userHost = `${query.user || 'Unknown'}@${query.host || 'Unknown'}`;
        
        html += `
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-orange-100 text-orange-800">
                        Locked
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${query.timestamp}</td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-orange-100 text-orange-800">
                        ${query.time}s
                    </span>
                </td>
                <td class="px-6 py-4 text-sm text-gray-900 truncate" title="${userHost}">${userHost}</td>
                <td class="px-6 py-4 text-sm text-gray-900 font-mono break-all" title="${query.info || 'No query info'}">
                    ${query.info || 'No query info'}
                    ${stateInfo !== 'Unknown' ? `<br><small class="text-orange-600">State: ${stateInfo}</small>` : ''}
                </td>
            </tr>
        `;
    });
    
    // Add duplicate queries
    duplicateQueries.slice(0, 3).forEach(query => {
        const severityColors = {
            'critical': 'bg-red-100 text-red-800',
            'high': 'bg-orange-100 text-orange-800',
            'medium': 'bg-yellow-100 text-yellow-800',
            'low': 'bg-blue-100 text-blue-800',
            'minimal': 'bg-gray-100 text-gray-800'
        };
        
        const severityColor = severityColors[query.severity] || 'bg-gray-100 text-gray-800';
        
        html += `
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                        Duplicate
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${query.last_seen}</td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${severityColor}">
                        ${query.count}x
                    </span>
                </td>
                <td class="px-6 py-4 text-sm text-gray-900 truncate" title="Multiple endpoints">Multiple endpoints</td>
                <td class="px-6 py-4 text-sm text-gray-900 font-mono break-all" title="${query.sql}">
                    ${query.sql.length > 100 ? query.sql.substring(0, 100) + '...' : query.sql}
                    <br><small class="text-purple-600">Avg: ${query.avg_time}ms | Severity: ${query.severity.toUpperCase()}</small>
                </td>
            </tr>
        `;
    });
    
    html += `
                </tbody>
            </table>
        </div>
    `;
    
    container.innerHTML = html;
}

// Refresh slow queries manually
function refreshSlowQueries() {
    loadSlowQueries();
}

// Scroll to slow queries section
function scrollToSlowQueries() {
    const element = document.getElementById('slow-queries-section');
    if (element) {
        element.scrollIntoView({ 
            behavior: 'smooth', 
            block: 'start' 
        });
        
        // Add highlight effect
        element.style.transition = 'box-shadow 0.3s ease';
        element.style.boxShadow = '0 0 0 3px rgba(59, 130, 246, 0.3)';
        
        setTimeout(() => {
            element.style.boxShadow = '';
        }, 2000);
    }
}

// Scroll to database performance section
function scrollToDatabasePerformance() {
    const element = document.querySelector('[id*="database-performance"]');
    if (element) {
        element.scrollIntoView({ 
            behavior: 'smooth', 
            block: 'start' 
        });
        
        // Add highlight effect
        element.style.transition = 'box-shadow 0.3s ease';
        element.style.boxShadow = '0 0 0 3px rgba(59, 130, 246, 0.3)';
        
        setTimeout(() => {
            element.style.boxShadow = '';
        }, 2000);
    }
}

// Handle refresh button click
function handleRefresh() {
    console.log('Refresh button clicked');
    
    const refreshBtn = document.getElementById('refresh-btn');
    if (!refreshBtn) {
        console.error('Refresh button not found!');
        return;
    }
    
    const icon = refreshBtn.querySelector('i');
    if (!icon) {
        console.error('Refresh icon not found!');
        return;
    }
    
    // Add loading state
    refreshBtn.disabled = true;
    refreshBtn.classList.add('opacity-50', 'cursor-not-allowed');
    icon.classList.add('animate-spin');
    
    console.log('Starting refresh process...');
    
    // Call refresh functions
    Promise.all([
        refreshData(),
        loadPerformanceChart(),
        loadDatabasePerformance(),
        loadSlowQueries()
    ]).finally(() => {
        console.log('Refresh process completed');
        // Remove loading state
        refreshBtn.disabled = false;
        refreshBtn.classList.remove('opacity-50', 'cursor-not-allowed');
        icon.classList.remove('animate-spin');
    });
}

// Main refresh function
function refreshData() {
    console.log('Refreshing data...');
    return fetch('{{ route("system-health.data") }}')
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            console.log('Data refreshed:', data);
            
            // Update timestamp
            const lastUpdateElement = document.getElementById('last-update');
            if (lastUpdateElement) {
                lastUpdateElement.textContent = 'Last Update: ' + data.timestamp;
            }
            
            // Update system status
            const statusElement = document.querySelector('.inline-flex.items-center.px-3.py-1.rounded-full');
            if (statusElement) {
                statusElement.textContent = data.health.status.charAt(0).toUpperCase() + data.health.status.slice(1);
                statusElement.className = `inline-flex items-center px-3 py-1 rounded-full text-sm font-medium ${data.health.status === 'healthy' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}`;
            }
            
            // Update performance metrics
            updateMetric('Avg Response Time', data.performance.avg_response_time);
            updateMetric('Slow Queries', data.performance.slow_queries_count);
            updateMetric('Cache Hit Rate', data.performance.cache_hit_rate);
            updateMetric('Active Users', data.health.active_users);
            
            // Update memory usage progress bar
            if (data.health.memory_usage && !data.health.memory_usage.error) {
                updateProgressBar('memory', data.health.memory_usage.percentage, data.health.memory_usage.current);
            }
            
            // Update disk space progress bar
            if (data.health.disk_space && !data.health.disk_space.error) {
                updateProgressBar('disk', data.health.disk_space.percentage, data.health.disk_space.used);
            }
        })
        .catch(error => {
            console.error('Error refreshing data:', error);
            // Show error message to user
            const lastUpdateElement = document.getElementById('last-update');
            if (lastUpdateElement) {
                lastUpdateElement.textContent = 'Error: ' + error.message;
                lastUpdateElement.className = 'px-3 py-1 text-sm font-medium rounded-full bg-red-100 text-red-800';
            }
        });
}

function updateMetric(metricName, value) {
    console.log(`Updating metric: ${metricName} = ${value}`);
    
    // Find elements by looking for specific text content
    const allElements = document.querySelectorAll('*');
    let found = false;
    
    allElements.forEach(element => {
        if (element.textContent && element.textContent.trim() === metricName) {
            // Look for the value element in the same card
            const card = element.closest('.bg-white');
            if (card) {
                const valueElement = card.querySelector('.text-2xl.font-bold');
                if (valueElement) {
                    valueElement.textContent = value || 'N/A';
                    found = true;
                    console.log(`Updated ${metricName} to ${value}`);
                }
            }
        }
    });
    
    if (!found) {
        console.warn(`Could not find element for metric: ${metricName}`);
    }
}

function updateProgressBar(type, percentage, value) {
    console.log(`Updating progress bar: ${type} = ${percentage}%`);
    
    // Find progress bars by looking for specific patterns
    const progressBars = document.querySelectorAll('.bg-primary-600, .bg-success-600');
    let found = false;
    
    progressBars.forEach(bar => {
        if (bar.style.width !== undefined) {
            bar.style.width = percentage + '%';
            found = true;
            console.log(`Updated progress bar to ${percentage}%`);
        }
    });
    
    // Update percentage text
    const percentageElements = document.querySelectorAll('.text-xs.text-gray-500');
    percentageElements.forEach(element => {
        if (element.textContent && element.textContent.includes('% used')) {
            element.textContent = percentage + '% used';
            found = true;
        }
    });
    
    if (!found) {
        console.warn(`Could not find progress bar for type: ${type}`);
    }
}

// Initialize everything when page loads
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM Content Loaded - Initializing System Health Dashboard');
    
    // Test if routes are working
    console.log('Testing routes...');
    console.log('System Health Data Route:', '{{ route("system-health.data") }}');
    console.log('Performance Chart Route:', '{{ route("system-health.performance-chart") }}');
    console.log('Database Performance Route:', '{{ route("system-health.database-performance") }}');
    console.log('Slow Queries Route:', '{{ route("system-health.slow-queries") }}');
    
    // Initialize chart
    try {
        initializeChart();
        console.log('Chart initialized successfully');
    } catch (error) {
        console.error('Error initializing chart:', error);
    }
    
    // Load initial data
    try {
        loadPerformanceChart();
        loadDatabasePerformance();
        loadSlowQueries();
        console.log('Initial data loaded');
    } catch (error) {
        console.error('Error loading initial data:', error);
    }
    
    // Start auto-refresh
    refreshInterval = setInterval(() => {
        console.log('Auto-refresh triggered');
        refreshData();
        loadPerformanceChart();
        loadDatabasePerformance();
        loadSlowQueries();
    }, 30000); // 30 seconds
    
    console.log('System Health Dashboard initialized successfully');
});

// Stop auto-refresh when page is hidden
document.addEventListener('visibilitychange', function() {
    if (document.hidden) {
        clearInterval(refreshInterval);
    } else {
        refreshInterval = setInterval(() => {
            refreshData();
            loadPerformanceChart();
            loadDatabasePerformance();
            loadSlowQueries();
        }, 30000);
    }
});
</script>
@endsection
