@php
    $deploy = $deployInfo ?? [];
    $available = ! empty($deploy['available']);
@endphp
@if($available)
    <a href="{{ route('system-health.index') }}#deploy-source"
       class="hidden lg:inline-flex items-center gap-1.5 max-w-[14rem] px-2.5 py-1 rounded-lg border border-gray-200 bg-gray-50 hover:bg-gray-100 transition-colors text-left shrink-0"
       title="Source: {{ $deploy['branch'] }} @ {{ $deploy['commit_short'] }}&#10;Deploy: {{ $deploy['deployed_at_label'] }}&#10;Commit: {{ $deploy['committed_at_label'] }}">
        <span class="text-[10px] font-semibold uppercase tracking-wide px-1.5 py-0.5 rounded {{ $deploy['env_badge_class'] ?? 'bg-gray-100 text-gray-800' }}">
            {{ $deploy['env_label'] ?? $deploy['env'] }}
        </span>
        <span class="min-w-0 truncate font-mono text-[11px] text-gray-700" title="{{ $deploy['label_short'] }}">
            {{ $deploy['label_short'] }}
        </span>
        <span class="hidden xl:inline text-[10px] text-gray-500 whitespace-nowrap">
            {{ $deploy['deployed_at_label'] }}
        </span>
    </a>
@endif
