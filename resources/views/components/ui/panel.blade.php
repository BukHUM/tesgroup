{{-- Rendered by App\View\Components\Ui\Panel — see that class for usage. --}}
<section x-data="panel"
         data-panel-key="{{ $key }}"
         data-panel-open="{{ $open ? 'true' : 'false' }}"
         data-panel-url="{{ route('preferences.panels.update') }}"
         {{ $attributes->class('panel') }}>
    <h3>
        <button type="button" class="panel-header"
                x-on:click="toggle"
                aria-expanded="{{ $open ? 'true' : 'false' }}"
                x-bind:aria-expanded="open"
                aria-controls="{{ $domId() }}">
            <span class="min-w-0 flex-1">
                <span class="panel-title">{{ $title }}</span>
                @if ($description)
                    <span class="panel-description">{{ $description }}</span>
                @endif
            </span>
            {{ $status ?? '' }}
            <svg class="chevron h-4 w-4 shrink-0" width="16" height="16" viewBox="0 0 16 16" aria-hidden="true"><path d="M6 4l4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </button>
    </h3>

    <div id="{{ $domId() }}" class="panel-body" x-show="open" @unless ($open) style="display: none" @endunless>
        {{ $slot }}
    </div>
</section>
