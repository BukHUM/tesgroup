@php
    $deploy = $deployInfo ?? [];
    $available = ! empty($deploy['available']);
@endphp
@if($available)
    <div class="tes-sidebar__deploy shrink-0 border-t border-white/10 px-3 py-2.5">
        <a href="{{ route('system-health.index') }}#deploy-source"
           class="block rounded-lg bg-white/5 hover:bg-white/10 px-2.5 py-2 transition-colors"
           title="ดูรายละเอียด deploy">
            <p class="text-[10px] font-semibold uppercase tracking-wide text-white/50 mb-1">Source code</p>
            <p class="font-mono text-[11px] text-white truncate">{{ $deploy['label_short'] }}</p>
            <p class="text-[10px] text-white/60 mt-1 truncate">
                Deploy {{ $deploy['deployed_at_label'] }}
            </p>
            <span class="inline-block mt-1.5 text-[9px] font-semibold uppercase tracking-wide px-1.5 py-0.5 rounded {{ $deploy['env_badge_class'] ?? 'bg-gray-100 text-gray-800' }}">
                {{ $deploy['env_label'] ?? $deploy['env'] }}
            </span>
        </a>
    </div>
@endif
