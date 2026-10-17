{{--
    Top-right account menu. <x-user-menu :user="auth()->user()" />
    Items: config/user_menu.php, then "ออกจากระบบ" (POST, CSRF). No logout button anywhere else.
--}}
@props(['user'])

@php
    use Illuminate\Support\Facades\Route;

    $name = trim((string) ($user?->name ?? ''));
    $initial = $name !== '' ? mb_strtoupper(mb_substr($name, 0, 1)) : '?';
    $items = array_values(array_filter((array) config('user_menu', []), fn (array $item): bool => Route::has($item['route'])));
@endphp

<div x-data="dropdown" class="relative" x-on:keydown.escape="close" x-on:click.outside="dismiss">
    <button type="button" x-ref="button"
            class="flex items-center gap-2 rounded-md py-1 pl-1 pr-2 text-sm text-ink-700 hover:bg-surface-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-600/40"
            x-on:click="toggle"
            aria-haspopup="menu" aria-expanded="false" x-bind:aria-expanded="open" aria-controls="user-menu">
        <span class="avatar" aria-hidden="true">{{ $initial }}</span>
        <span class="hidden max-w-40 truncate sm:block">{{ $name }}</span>
        <svg class="chevron hidden h-4 w-4 shrink-0 rotate-90 sm:block" width="16" height="16" viewBox="0 0 16 16" aria-hidden="true"><path d="M6 4l4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <span class="sr-only">เมนูบัญชีผู้ใช้</span>
    </button>

    <div id="user-menu" x-ref="menu" class="dropdown-menu" role="menu" aria-label="บัญชีผู้ใช้"
         x-show="open" style="display: none"
         x-on:keydown.arrow-down.prevent="next" x-on:keydown.arrow-up.prevent="prev" x-on:keydown.tab="dismiss">
        <div class="px-3 py-2">
            <p class="truncate text-sm font-medium text-ink-900">{{ $name }}</p>
            @if ($user?->email)
                <p class="truncate text-xs text-ink-500">{{ $user->email }}</p>
            @endif
        </div>
        <div class="dropdown-divider" role="separator"></div>

        @foreach ($items as $item)
            <a href="{{ route($item['route']) }}" role="menuitem" tabindex="-1" @class(['dropdown-item', 'font-medium text-ink-900' => request()->routeIs($item['route'])])>
                <x-ui.icon :name="$item['icon'] ?? null" />
                {{ $item['label'] }}
            </a>
        @endforeach

        @if ($items !== [])
            <div class="dropdown-divider" role="separator"></div>
        @endif

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" role="menuitem" tabindex="-1" class="dropdown-item dropdown-item-danger">
                <x-ui.icon name="log-out" />
                ออกจากระบบ
            </button>
        </form>
    </div>
</div>
