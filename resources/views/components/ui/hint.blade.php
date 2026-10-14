{{--
    Why this setting exists + where to get the values + short steps.
    <x-ui.hint :links="['line-developers-console', 'line-messaging-api-docs']">
        <x-slot:why>ใช้ส่งแจ้งเตือนสถานะคำสั่งซื้อถึงลูกค้าผ่าน LINE OA ถ้าไม่ตั้งค่า ลูกค้าจะได้รับแจ้งทางอีเมลเท่านั้น</x-slot:why>
        <ol><li>…</li></ol>
    </x-ui.hint>
    Links are keys of config/external_links.php (or ['label' => …, 'url' => 'https://…']).
--}}
@props(['links' => []])

<div {{ $attributes->class('hint') }} role="note">
    <svg class="mt-0.5 size-4 shrink-0 text-info-600" viewBox="0 0 16 16" aria-hidden="true"><circle cx="8" cy="8" r="6.25" fill="none" stroke="currentColor" stroke-width="1.4"/><path d="M8 7.25v3.5M8 5.2v.05" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
    <div class="min-w-0 space-y-2">
        @isset($why)
            <p class="font-medium text-ink-800">{{ $why }}</p>
        @endisset
        @if (trim($slot) !== '')
            <div class="hint-steps">{{ $slot }}</div>
        @endif
        @if ($links !== [])
            <ul class="flex flex-wrap gap-x-5 gap-y-1">
                @foreach ($links as $link)
                    <li><x-ui.external-link :to="$link" /></li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
