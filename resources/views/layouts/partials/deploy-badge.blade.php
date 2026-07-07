@php
    $deploy = $deployInfo ?? [];
    $available = ! empty($deploy['available']);
    $deployAt = ($deploy['deployed_at_label'] ?? '—') !== '—'
        ? $deploy['deployed_at_label']
        : ($deploy['committed_at_label'] ?? '—');
@endphp
@if($available)
    <a href="{{ route('system-health.index') }}#deploy-source"
       class="hidden lg:inline-flex flex-col max-w-[11rem] px-2.5 py-1.5 rounded-lg border border-gray-200 bg-gray-50 hover:bg-gray-100 transition-colors text-left shrink-0 leading-tight"
       title="{{ $deploy['branch'] ?? '' }} @ {{ $deploy['commit_short'] }} — {{ $deployAt }}">
        <span class="text-[10px] font-semibold text-gray-500">Source Code</span>
        <span class="font-mono text-[11px] font-medium text-gray-800 truncate">{{ $deploy['commit_short'] }}</span>
        <span class="text-[10px] text-gray-500 whitespace-nowrap">{{ $deployAt }}</span>
    </a>
@endif
