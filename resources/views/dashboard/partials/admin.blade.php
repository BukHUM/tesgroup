@include('dashboard.partials.kpi-cards')

@include('dashboard.partials.pending-device-registration')

@if(!empty($admin_routes))
    <div class="dashboard-panel bg-white rounded-lg shadow-sm border border-gray-200 mb-8">
        <div class="p-5 border-b border-gray-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-lg font-semibold text-gray-900">สรุปทุกสายงาน (วันนี้)</h3>
                <p class="mt-0.5 text-xs text-gray-500">ตัวเลขที่มีงานจะเด่น — ค่าว่างแสดงเป็น —</p>
            </div>
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-gray-500">
                <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-amber-400"></span>รอ</span>
                <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-sky-400"></span>กำลังขน</span>
                <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-indigo-400"></span>รอลงโรง</span>
                <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-emerald-400"></span>เสร็จ</span>
                <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-rose-400"></span>ค้าง</span>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500 border-b border-slate-200">
                        <th class="px-5 py-3 pr-4 font-semibold normal-case tracking-normal text-sm">สายงาน</th>
                        <th class="px-2 py-3 text-center font-semibold normal-case tracking-normal text-sm">ทั้งหมด</th>
                        <th class="px-2 py-3 text-center font-semibold normal-case tracking-normal text-sm">รอ</th>
                        <th class="px-2 py-3 text-center font-semibold normal-case tracking-normal text-sm">กำลังขน</th>
                        <th class="px-2 py-3 text-center font-semibold normal-case tracking-normal text-sm">รอลงโรงกำจัด</th>
                        <th class="px-2 py-3 text-center font-semibold normal-case tracking-normal text-sm">เสร็จ</th>
                        <th class="px-5 py-3 pl-2 text-center font-semibold normal-case tracking-normal text-sm">ค้าง</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($admin_routes as $panel)
                        @php
                            $s = $panel['stats'];
                            $total = (int) ($s['total'] ?? 0);
                            $pending = (int) ($s['pending'] ?? 0);
                            $inTransit = (int) ($s['in_transit'] ?? 0);
                            $enRoute = (int) ($s['en_route_factory'] ?? 0);
                            $completed = (int) ($s['completed'] ?? 0);
                            $overdue = (int) ($s['overdue'] ?? 0);
                            $hasOverdue = $overdue > 0;
                            $hasActive = ($pending + $inTransit + $enRoute) > 0;
                            $rowTone = $hasOverdue
                                ? 'bg-rose-50/70 hover:bg-rose-50'
                                : ($hasActive
                                    ? 'bg-sky-50/40 hover:bg-sky-50/70'
                                    : ($total > 0 ? 'hover:bg-slate-50' : 'opacity-70 hover:opacity-100 hover:bg-slate-50'));
                        @endphp
                        <tr class="{{ $rowTone }} transition-colors">
                            <td class="px-5 py-2.5 pr-4 {{ $hasOverdue ? 'border-l-4 border-l-rose-400' : ($hasActive ? 'border-l-4 border-l-sky-300' : 'border-l-4 border-l-transparent') }}">
                                <a href="{{ $panel['transactions_url'] }}"
                                   class="font-medium text-primary-700 hover:text-primary-800 hover:underline">
                                    {{ $panel['label'] }}
                                </a>
                            </td>
                            <td class="px-2 py-2.5 text-center">
                                <x-dashboard-count-cell :value="$total" tone="neutral" />
                            </td>
                            <td class="px-2 py-2.5 text-center">
                                <x-dashboard-count-cell :value="$pending" tone="pending" />
                            </td>
                            <td class="px-2 py-2.5 text-center">
                                <x-dashboard-count-cell :value="$inTransit" tone="progress" />
                            </td>
                            <td class="px-2 py-2.5 text-center">
                                <x-dashboard-count-cell :value="$enRoute" tone="factory" />
                            </td>
                            <td class="px-2 py-2.5 text-center">
                                <x-dashboard-count-cell :value="$completed" tone="success" />
                            </td>
                            <td class="px-5 py-2.5 pl-2 text-center">
                                <x-dashboard-count-cell :value="$overdue" tone="danger" />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

@if(!empty($alerts))
    <div class="mb-6 space-y-2">
        @foreach($alerts as $alert)
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                <i class="fas fa-bell mr-2"></i>{{ $alert }}
            </div>
        @endforeach
    </div>
@endif

<div class="mb-8">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        @include('dashboard.partials.recent-activities')
        @include('dashboard.partials.live-users')
    </div>
</div>
