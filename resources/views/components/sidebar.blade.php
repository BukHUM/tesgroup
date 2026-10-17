{{--
    Sidebar rendered from App\Support\Navigation (config/navigation.php).
    - Groups collapsed by default; the user's expanded groups come from the DB and are rendered
      server-side (aria-expanded + display:none), so there is no flash before Alpine starts.
    - Scrollable without a visible scrollbar (.scrollbar-none).
    - Desktop "collapsed" = icon rail: icons stay visible, labels become tooltips, groups open a flyout.
    Must be inside the element that has x-data="sidebar" (see components/layouts/app.blade.php).
--}}
@props(['navigation', 'brand' => config('app.name'), 'tagline' => null])

<aside id="app-sidebar" class="app-sidebar" aria-label="เมนูหลัก" x-on:click.outside="closeFlyout">
    <div class="sidebar-brand">
        {{ $logo ?? '' }}
        <div class="sidebar-brand-text min-w-0">
            <p class="truncate text-sm font-semibold text-ink-900">{{ $brand }}</p>
            @if ($tagline)
                <p class="truncate text-xs text-ink-500">{{ $tagline }}</p>
            @endif
        </div>
    </div>

    <nav class="sidebar-nav scrollbar-none" x-on:scroll="closeFlyout">
        <ul class="space-y-0.5">
            @foreach ($navigation->entries() as $entry)
                @if ($entry['items'] === [])
                    <li class="mb-2">
                        <a href="{{ $entry['url'] }}" x-on:click="closeMobile" data-nav-label="{{ $entry['label'] }}" aria-label="{{ $entry['label'] }}"
                           @class(['nav-link', 'nav-link-active' => $entry['active']]) @if ($entry['active']) aria-current="page" @endif>
                            <x-ui.icon :name="$entry['icon']" />
                            <span class="nav-label">{{ $entry['label'] }}</span>
                        </a>
                    </li>
                @else
                    <li>
                        <button type="button" @class(['nav-group', 'nav-group-active' => $entry['active']])
                                x-on:click="groupClick('{{ $entry['key'] }}')"
                                x-bind:aria-expanded="groupExpanded('{{ $entry['key'] }}')"
                                aria-expanded="{{ $entry['open'] ? 'true' : 'false' }}"
                                aria-controls="nav-{{ $entry['key'] }}"
                                data-nav-label="{{ $entry['label'] }}">
                            <x-ui.icon :name="$entry['icon']" class="nav-group-icon" />
                            <span class="nav-label">{{ $entry['label'] }}</span>
                            <svg class="chevron h-4 w-4 shrink-0" width="16" height="16" viewBox="0 0 16 16" aria-hidden="true"><path d="M6 4l4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>

                        <ul id="nav-{{ $entry['key'] }}" class="nav-sublist"
                            x-show="isOpen('{{ $entry['key'] }}')"
                            x-bind:data-flyout-open="isFlyout('{{ $entry['key'] }}')"
                            @unless ($entry['open']) style="display: none" @endunless>
                            <li class="nav-flyout-title" aria-hidden="true">{{ $entry['label'] }}</li>
                            @foreach ($entry['items'] as $item)
                                <li>
                                    <a href="{{ $item['url'] }}" x-on:click="closeMobile" @class(['nav-link', 'nav-link-active' => $item['active']]) @if ($item['active']) aria-current="page" @endif>
                                        <x-ui.icon :name="$item['icon']" />
                                        <span class="nav-label">{{ $item['label'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </li>
                @endif
            @endforeach
        </ul>
    </nav>

    {{-- No logout / account actions here — they live in the top-right <x-user-menu>. --}}
</aside>
