@props(['sections' => []])

@if(count($sections) > 0)
<nav id="mobile-settings-rules-nav"
     class="mobile-settings-rules-nav mb-5 overflow-x-auto rounded-lg border border-gray-200 bg-white p-2 shadow-sm lg:mb-0"
     aria-label="เมนูย่อยในหน้านี้">
    <p class="mb-2 hidden px-2 text-[11px] font-semibold uppercase tracking-wide text-gray-500 lg:block">ไปยังกลุ่ม</p>
    <ul class="flex min-w-max gap-1 lg:flex-col">
        @foreach($sections as $section)
            <li>
                <a href="#{{ $section['id'] }}"
                   data-rules-anchor
                   class="inline-flex w-full items-center gap-2 whitespace-nowrap rounded-lg px-3 py-2 text-sm text-gray-700 transition hover:bg-primary-50 hover:text-primary-700">
                    <i class="fas {{ $section['icon'] ?? 'fa-circle' }} w-4 text-center text-xs text-gray-400"></i>
                    {{ $section['label'] }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
@endif
