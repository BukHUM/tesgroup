{{--
    Inline <script> with Vite CSP nonce (SecurityHeaders::cspPolicy).
    Migrate Blade `<script>` blocks here so enforce mode can drop 'unsafe-inline'.
    External src: <x-csp-script src="https://…" />
--}}
@props([
    'src' => null,
    'type' => null,
])
<script
    @if ($src) src="{{ $src }}" @endif
    @if ($type) type="{{ $type }}" @endif
    nonce="{{ Illuminate\Support\Facades\Vite::cspNonce() }}"
    {{ $attributes }}
>@if (! $src){!! $slot !!}@endif</script>
