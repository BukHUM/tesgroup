@php
    $steps = [
        [
            'icon' => 'fa-calendar-day',
            'title' => 'วันและประเภทขยะ',
            'desc' => 'เลือกวันที่เข้าเก็บขนและประเภทขยะ',
            'tone' => 'blue',
        ],
        [
            'icon' => 'fa-route',
            'title' => 'สายงาน',
            'desc' => 'เลือกสายงาน — ภูมิภาคแสดงอัตโนมัติ',
            'tone' => 'amber',
        ],
        [
            'icon' => 'fa-hospital',
            'title' => 'โรงพยาบาล',
            'desc' => 'เลือกโรงในสาย (โรงที่ผูกสายแล้วขึ้นก่อน) แล้วกำหนดเวลา / ทำซ้ำล่วงหน้าได้',
            'tone' => 'emerald',
        ],
        [
            'icon' => 'fa-industry',
            'title' => 'โรงกำจัดมูลฝอย',
            'desc' => 'เลือกหลังโรงพยาบาล — ตามสัญญาโรงพยาบาล → สายงาน → ภูมิภาค',
            'tone' => 'cyan',
        ],
        [
            'icon' => 'fa-users',
            'title' => 'บุคลากรและรถ',
            'desc' => 'เลือกคนขับ เที่ยวที่ รถ และพนักงานเก็บขน — เที่ยวใหม่ในวันเดียวกันเลือกรถ/ทีมใหม่ได้',
            'tone' => 'violet',
        ],
    ];

    $toneClasses = [
        'blue' => ['ring' => 'ring-blue-100', 'bg' => 'bg-blue-100', 'text' => 'text-blue-700', 'line' => 'bg-blue-200'],
        'amber' => ['ring' => 'ring-amber-100', 'bg' => 'bg-amber-100', 'text' => 'text-amber-700', 'line' => 'bg-amber-200'],
        'emerald' => ['ring' => 'ring-emerald-100', 'bg' => 'bg-emerald-100', 'text' => 'text-emerald-700', 'line' => 'bg-emerald-200'],
        'cyan' => ['ring' => 'ring-cyan-100', 'bg' => 'bg-cyan-100', 'text' => 'text-cyan-700', 'line' => 'bg-cyan-200'],
        'violet' => ['ring' => 'ring-violet-100', 'bg' => 'bg-violet-100', 'text' => 'text-violet-700', 'line' => 'bg-violet-200'],
    ];
@endphp

<ol class="relative space-y-0">
    @foreach($steps as $index => $step)
        @php
            $pal = $toneClasses[$step['tone']] ?? $toneClasses['blue'];
            $isLast = $index === count($steps) - 1;
        @endphp
        <li class="relative flex gap-3 pb-5 {{ $isLast ? 'pb-0' : '' }}">
            @if(! $isLast)
                <span class="absolute left-[15px] top-8 bottom-0 w-0.5 {{ $pal['line'] }}" aria-hidden="true"></span>
            @endif
            <span @class([
                'relative z-[1] flex h-8 w-8 shrink-0 items-center justify-center rounded-full ring-4',
                $pal['ring'],
                $pal['bg'],
                $pal['text'],
            ])>
                <i class="fas {{ $step['icon'] }} text-xs"></i>
            </span>
            <div class="min-w-0 pt-0.5">
                <p class="text-sm font-semibold text-gray-900">
                    <span class="mr-1.5 text-xs font-bold text-gray-400">{{ $index + 1 }}</span>
                    {{ $step['title'] }}
                </p>
                <p class="mt-0.5 text-xs leading-relaxed text-gray-600">{{ $step['desc'] }}</p>
            </div>
        </li>
    @endforeach
</ol>

<p class="mt-4 rounded-lg border border-gray-100 bg-gray-50 px-3 py-2 text-xs text-gray-600">
    <i class="fas fa-lightbulb mr-1 text-amber-500"></i>
    ช่องที่มี <span class="font-semibold text-red-600">*</span> ต้องกรอกก่อนบันทึก
</p>
