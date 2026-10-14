{{-- Read-only value the admin must paste into a provider console (webhook / callback URL). --}}
@props(['label', 'value', 'id' => null])

@php($id ??= 'copy-'.substr(md5($value), 0, 8))

<div class="space-y-1.5" x-data="copyValue">
    <label for="{{ $id }}" class="form-label">{{ $label }}</label>
    <div class="flex gap-2">
        <input id="{{ $id }}" type="text" value="{{ $value }}" readonly class="form-control font-mono text-xs" x-ref="source">
        <button type="button" class="btn btn-secondary shrink-0" x-on:click="copy" x-text="label">คัดลอก</button>
    </div>
</div>
