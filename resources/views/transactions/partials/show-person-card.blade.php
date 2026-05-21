@props([
    'user' => null,
    'emptyText' => 'ไม่ระบุ',
    'tone' => 'blue',
])

@php
    $tones = [
        'blue' => ['border' => 'border-blue-100', 'bg' => 'bg-blue-50/80', 'iconBg' => 'bg-blue-100', 'icon' => 'text-blue-600'],
        'emerald' => ['border' => 'border-emerald-100', 'bg' => 'bg-emerald-50/80', 'iconBg' => 'bg-emerald-100', 'icon' => 'text-emerald-600'],
        'violet' => ['border' => 'border-violet-100', 'bg' => 'bg-violet-50/80', 'iconBg' => 'bg-violet-100', 'icon' => 'text-violet-600'],
    ];
    $pal = $tones[$tone] ?? $tones['blue'];
@endphp

@if($user)
    <div @class(['flex items-center gap-3 rounded-lg border p-3', $pal['border'], $pal['bg']])>
        <x-user-avatar :user="$user" :size="40" shape="rounded-lg" />
        <div class="min-w-0">
            <p class="text-sm font-medium text-gray-900 truncate">{{ $user->full_name ?? $user->name ?? $user->uname ?? $emptyText }}</p>
            @if(!empty($user->id))
                <p class="text-xs text-gray-500">ID: {{ $user->id }}</p>
            @endif
        </div>
    </div>
@else
    <div class="flex items-center gap-3 rounded-lg border border-dashed border-gray-200 bg-gray-50/50 p-3 text-sm text-gray-500">
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-gray-100">
            <i class="fas fa-user-slash text-gray-400"></i>
        </div>
        <span>{{ $emptyText }}</span>
    </div>
@endif
