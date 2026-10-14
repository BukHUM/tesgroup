{{-- <x-ui.icon name="users" /> — Heroicons outline via blade-ui-kit/blade-heroicons. Never emoji. --}}
@props(['name' => null])

@if ($name && function_exists('svg'))
    <x-dynamic-component :component="'heroicon-o-'.$name" {{ $attributes->class('size-4 shrink-0') }} aria-hidden="true" />
@endif
