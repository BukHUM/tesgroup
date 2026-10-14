{{--
    <x-ui.input name="email" label="อีเมล" type="email" required />
    Focus shows a ring only — the border never changes on focus (.form-control in ui-kit.css).
--}}
@props([
    'name',
    'label' => null,
    'type' => 'text',
    'hint' => null,
    'value' => null,
])

@php
    $id = $attributes->get('id', str_replace(['[', ']'], ['_', ''], $name));
    $errorKey = str_replace(['[', ']'], ['.', ''], $name);
    $error = $errors->first($errorKey);
    $describedBy = collect([$hint ? "{$id}-hint" : null, $error ? "{$id}-error" : null])->filter()->implode(' ');
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $id }}" class="form-label">
            {{ $label }}
            @if ($attributes->has('required'))
                <span class="text-danger-600" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($errorKey, $value) }}" @endif
        @if ($error) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->except('id')->class(['form-control', 'form-control-invalid' => $error]) }}
    >

    @if ($hint && ! $error)
        <p id="{{ $id }}-hint" class="form-hint">{{ $hint }}</p>
    @endif

    @if ($error)
        <p id="{{ $id }}-error" class="form-error">{{ $error }}</p>
    @endif
</div>
