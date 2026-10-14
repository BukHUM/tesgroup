{{-- <x-ui.external-link to="line-developers-console" /> — key of config/external_links.php, or ['label','url']. HTTPS only, new tab. --}}
@props(['to'])

@php
    $link = is_array($to) ? $to : config("external_links.{$to}");

    if (! is_array($link) || ! str_starts_with((string) ($link['url'] ?? ''), 'https://')) {
        throw new InvalidArgumentException('Unknown or non-HTTPS external link ['.(is_string($to) ? $to : json_encode($to)).'] — add it to config/external_links.php');
    }
@endphp

<a href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer" {{ $attributes->class('external-link') }}>
    <span>{{ $link['label'] }}</span>
    <span class="text-ink-400">{{ parse_url($link['url'], PHP_URL_HOST) }}</span>
    <svg class="size-3.5 shrink-0" viewBox="0 0 16 16" aria-hidden="true"><path d="M6.5 3.5h-3v9h9v-3M9.5 2.5h4v4M13.5 2.5l-6 6" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
    <span class="sr-only">(เปิดในแท็บใหม่)</span>
</a>
