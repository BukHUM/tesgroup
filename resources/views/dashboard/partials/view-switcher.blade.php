@if($can_switch ?? false)
    <form method="POST" action="{{ route('dashboard.set-view') }}" class="flex flex-wrap items-center gap-2" id="dashboard-view-form">
        @csrf
        @if(!empty($period) && $period !== 'today')
            <input type="hidden" name="period" value="{{ $period }}">
        @endif
        <span class="text-sm text-gray-500 shrink-0">ชุดแดชบอร์ด:</span>
        <div class="flex flex-wrap gap-2">
            @foreach($allowed_dashboards as $item)
                <button type="submit" name="dashboard" value="{{ $item->code }}"
                        class="px-3 py-1.5 text-sm font-medium rounded-full transition-colors {{ ($dashboard->code ?? '') === $item->code ? 'bg-primary-100 text-primary-800 ring-1 ring-primary-200' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                    {{ $item->name }}
                </button>
            @endforeach
        </div>
    </form>
@endif
