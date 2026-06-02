@php
    $staffGroups = $route->routeStaffByDepartment();
    $toneClasses = [
        'emerald' => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
        'blue' => 'bg-blue-100 text-blue-800 ring-blue-200',
        'violet' => 'bg-violet-100 text-violet-800 ring-violet-200',
        'indigo' => 'bg-indigo-100 text-indigo-800 ring-indigo-200',
        'slate' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'gray' => 'bg-gray-100 text-gray-700 ring-gray-200',
    ];
@endphp

@if($staffGroups === [])
    <span class="text-sm text-gray-400">—</span>
@else
    <div class="flex flex-wrap items-center gap-1.5">
        @foreach($staffGroups as $group)
            @php
                $display = \App\Models\ParentZone::routeStaffDepartmentDisplay((string) ($group['dep_id'] ?? ''));
                $tone = $toneClasses[$display['tone']] ?? $toneClasses['gray'];
                $label = $group['department'].' '.$group['count'].' คน';
            @endphp
            <span
                class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $tone }}"
                title="{{ $label }}"
                aria-label="{{ $label }}"
            >
                <i class="fas {{ $display['icon'] }} text-[10px]" aria-hidden="true"></i>
                <span>{{ $group['count'] }}</span>
            </span>
        @endforeach
    </div>
@endif
