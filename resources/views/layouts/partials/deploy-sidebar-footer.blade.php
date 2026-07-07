@php
    $deploy = $deployInfo ?? [];
    $available = ! empty($deploy['available']);
    $deployAt = ($deploy['deployed_at_label'] ?? '—') !== '—'
        ? $deploy['deployed_at_label']
        : ($deploy['committed_at_label'] ?? '—');
@endphp
@if($available)
    <div class="tes-sidebar__deploy shrink-0 border-t border-white/10 px-3 py-2.5">
        <a href="{{ route('system-health.index') }}#deploy-source"
           class="block rounded-lg bg-white/5 hover:bg-white/10 px-2.5 py-2 transition-colors"
           title="ดูรายละเอียด Source Code">
            <p class="text-[10px] font-semibold text-white/70 mb-1">Source Code</p>
            <p class="font-mono text-[11px] text-white truncate">{{ $deploy['commit_short'] }}</p>
            <p class="text-[10px] text-white/60 mt-0.5 truncate">{{ $deployAt }}</p>
        </a>
    </div>
@endif
