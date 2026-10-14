{{--
    Level-1 sections of a page as URL-driven tabs (linkable, survives reload).
    <x-ui.tabs :tabs="$tabs" :current="$tab" />     $tab from App\Support\TabSelection::resolve()
--}}
@props(['tabs', 'current', 'param' => 'tab', 'label' => 'ส่วนของหน้านี้'])

<nav aria-label="{{ $label }}" {{ $attributes->class('tabs scrollbar-none') }}>
    @foreach ($tabs as $key => $text)
        <a href="{{ request()->fullUrlWithQuery([$param => $key, 'page' => null]) }}"
           @class(['tab', 'tab-active' => $key === $current])
           @if ($key === $current) aria-current="page" @endif>{{ $text }}</a>
    @endforeach
</nav>
