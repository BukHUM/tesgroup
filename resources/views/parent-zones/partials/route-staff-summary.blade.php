@php
    $staffGroups = $route->routeStaffByDepartment();
    $toneClasses = [
        'emerald' => ['box' => 'bg-emerald-50 border-emerald-100', 'icon' => 'bg-emerald-100 text-emerald-700', 'text' => 'text-emerald-900'],
        'blue' => ['box' => 'bg-blue-50 border-blue-100', 'icon' => 'bg-blue-100 text-blue-700', 'text' => 'text-blue-900'],
        'violet' => ['box' => 'bg-violet-50 border-violet-100', 'icon' => 'bg-violet-100 text-violet-700', 'text' => 'text-violet-900'],
        'indigo' => ['box' => 'bg-indigo-50 border-indigo-100', 'icon' => 'bg-indigo-100 text-indigo-700', 'text' => 'text-indigo-900'],
        'slate' => ['box' => 'bg-slate-50 border-slate-100', 'icon' => 'bg-slate-100 text-slate-600', 'text' => 'text-slate-900'],
        'gray' => ['box' => 'bg-gray-50 border-gray-100', 'icon' => 'bg-gray-100 text-gray-600', 'text' => 'text-gray-900'],
    ];
@endphp

@if($staffGroups === [])
    <div class="flex flex-col items-center py-6 text-center">
        <div class="mb-3 flex h-11 w-11 items-center justify-center rounded-full bg-gray-100">
            <i class="fas fa-users text-gray-400"></i>
        </div>
        <p class="text-sm text-gray-500">ยังไม่มีเจ้าหน้าที่ผูกกับสายงานนี้</p>
    </div>
@else
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        @foreach($staffGroups as $group)
            @php
                $display = \App\Models\ParentZone::routeStaffDepartmentDisplay((string) ($group['dep_id'] ?? ''));
                $tone = $toneClasses[$display['tone']] ?? $toneClasses['gray'];
            @endphp
            <div class="flex items-start gap-3 rounded-lg border px-3.5 py-3 {{ $tone['box'] }}">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $tone['icon'] }}">
                    <i class="fas {{ $display['icon'] }} text-sm" aria-hidden="true"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-xs font-medium text-gray-600">{{ $group['department'] }}</p>
                    <p class="text-lg font-semibold leading-tight {{ $tone['text'] }}">{{ number_format($group['count']) }} <span class="text-sm font-medium">คน</span></p>
                    <p class="mt-1.5 text-xs leading-relaxed text-gray-700">{{ implode(', ', $group['names']) }}</p>
                </div>
            </div>
        @endforeach
    </div>
@endif
