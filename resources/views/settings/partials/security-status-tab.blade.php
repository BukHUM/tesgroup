@php
    $kpis = $report['kpis'];
    $checks = $report['checks'];
    $charts = $report['charts'];
    $statusLabel = [
        'pass' => 'ผ่าน',
        'warn' => 'ควรตรวจ',
        'fail' => 'ต้องแก้',
        'info' => 'ข้อมูล',
    ];
    $statusClass = [
        'pass' => 'text-green-700 bg-green-50 border-green-200',
        'warn' => 'text-amber-800 bg-amber-50 border-amber-200',
        'fail' => 'text-red-800 bg-red-50 border-red-200',
        'info' => 'text-gray-700 bg-gray-50 border-gray-200',
    ];
@endphp

<div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
        <p class="text-xs text-gray-500">ผ่าน</p>
        <p class="mt-1 text-2xl font-semibold text-green-700">{{ $kpis['pass'] }}</p>
    </div>
    <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
        <p class="text-xs text-gray-500">ควรตรวจ</p>
        <p class="mt-1 text-2xl font-semibold text-amber-700">{{ $kpis['warn'] }}</p>
    </div>
    <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
        <p class="text-xs text-gray-500">ต้องแก้</p>
        <p class="mt-1 text-2xl font-semibold text-red-700">{{ $kpis['fail'] }}</p>
    </div>
    <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
        <p class="text-xs text-gray-500">ล็อกอินผิดใน 24 ชม.</p>
        <p class="mt-1 text-2xl font-semibold text-gray-900">{{ number_format($kpis['login_failed_24h']) }}</p>
        @if($kpis['account_locked_24h'] > 0)
            <p class="mt-1 text-xs text-amber-800">พักบัญชี {{ number_format($kpis['account_locked_24h']) }} ครั้ง</p>
        @endif
    </div>
</div>

<div class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
    <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
        <h3 class="mb-3 text-sm font-semibold text-gray-900">ภาพรวมสถานะ</h3>
        <div class="relative mx-auto h-56 max-w-xs">
            <canvas id="security-status-doughnut" aria-label="กราฟภาพรวมสถานะความปลอดภัย"></canvas>
        </div>
    </div>
    <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
        <h3 class="mb-3 text-sm font-semibold text-gray-900">ล็อกอินผิด / พักบัญชี 14 วัน</h3>
        <div class="relative h-56">
            <canvas id="security-login-line" aria-label="กราฟล็อกอินผิดและพักบัญชี 14 วัน"></canvas>
        </div>
    </div>
</div>

<div class="space-y-3">
    <h3 class="text-sm font-semibold text-gray-900">รายการตรวจ</h3>
    @foreach($checks as $check)
        @php
            $href = $check['settings_panel']
                ? route('settings.security', ['tab' => 'settings', 'panel' => $check['settings_panel']])
                : null;
        @endphp
        <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="font-medium text-gray-900">{{ $check['label'] }}</p>
                    <p class="mt-1 text-sm text-gray-600">{{ $check['detail'] }}</p>
                    @if($href === null)
                        <p class="mt-1 text-xs text-gray-500">แก้ที่เซิร์ฟเวอร์ในไฟล์ .env</p>
                    @endif
                </div>
                <div class="flex shrink-0 flex-col items-end gap-2">
                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-medium {{ $statusClass[$check['status']] ?? $statusClass['info'] }}">
                        {{ $statusLabel[$check['status']] ?? $check['status'] }}
                    </span>
                    @if($href)
                        <a href="{{ $href }}" class="text-sm font-medium text-primary-600 hover:text-primary-800">
                            ไปตั้งค่า <i class="fas fa-arrow-right ml-1 text-xs" aria-hidden="true"></i>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @endforeach
</div>

@push('scripts')
<x-csp-script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" />
<x-csp-script>
document.addEventListener('DOMContentLoaded', function () {
    const statusCounts = @json($charts['status_counts']);
    const loginEvents = @json($charts['login_events_14d']);
    if (typeof Chart === 'undefined') return;

    const doughnutEl = document.getElementById('security-status-doughnut');
    if (doughnutEl) {
        new Chart(doughnutEl, {
            type: 'doughnut',
            data: {
                labels: ['ผ่าน', 'ควรตรวจ', 'ต้องแก้', 'ข้อมูล'],
                datasets: [{
                    data: [statusCounts.pass, statusCounts.warn, statusCounts.fail, statusCounts.info],
                    backgroundColor: ['#15803d', '#b45309', '#c62a2f', '#a1a1aa'],
                }],
            },
            options: {
                plugins: { legend: { position: 'bottom' } },
                maintainAspectRatio: false,
            },
        });
    }

    const lineEl = document.getElementById('security-login-line');
    if (lineEl) {
        new Chart(lineEl, {
            type: 'line',
            data: {
                labels: loginEvents.map(function (r) { return r.label; }),
                datasets: [
                    {
                        label: 'ล็อกอินผิด',
                        data: loginEvents.map(function (r) { return r.login_failed; }),
                        borderColor: '#c62a2f',
                        tension: 0.2,
                    },
                    {
                        label: 'พักบัญชี',
                        data: loginEvents.map(function (r) { return r.account_locked; }),
                        borderColor: '#b45309',
                        tension: 0.2,
                    },
                ],
            },
            options: {
                plugins: { legend: { position: 'bottom' } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
                maintainAspectRatio: false,
            },
        });
    }
});
</x-csp-script>
@endpush
