@props([
    'value',
    'checkboxClass',
    'inactive' => null,
    'disabled' => false,
    'title' => null,
    'show' => true,
    'subject' => null,
    'ariaLabel' => null,
])

<td {{ $attributes->class(['px-4', 'py-4', 'text-center', 'align-middle', 'tes-list-row-select']) }} data-no-row-nav>
    @if($show)
        <label class="tes-list-row-select-hit inline-flex items-center justify-center cursor-pointer">
            <input
                type="checkbox"
                value="{{ $value }}"
                @disabled($disabled)
                @if(filled($title)) title="{{ $title }}" @endif
                @if($inactive !== null) data-inactive="{{ $inactive }}" @endif
                @if(filled($subject)) data-subject="{{ e($subject) }}" @endif
                @if(filled($ariaLabel)) aria-label="{{ $ariaLabel }}" @endif
                class="{{ $checkboxClass }} rounded border-gray-300 text-primary-600 focus:ring-primary-500"
            />
        </label>
    @endif
</td>
