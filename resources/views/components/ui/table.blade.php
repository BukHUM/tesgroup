{{--
    Responsive table. Columns use <x-ui.th priority="secondary|tertiary"> / <x-ui.td priority="…">.
    Provide a "mobile" slot to render the lite card list below the sm breakpoint.

    <x-ui.table :empty="$orders->isEmpty()">
        <x-slot:head>
            <x-ui.th>เลขที่</x-ui.th>
            <x-ui.th priority="secondary">ลูกค้า</x-ui.th>
            <x-ui.th priority="tertiary" align="right">ยอดรวม</x-ui.th>
        </x-slot:head>

        @foreach ($orders as $order)
            <tr> <x-ui.td>…</x-ui.td> … </tr>
        @endforeach

        <x-slot:mobile>
            @foreach ($orders as $order) <li>…compact card…</li> @endforeach
        </x-slot:mobile>

        <x-slot:footer><x-ui.pagination :paginator="$orders" /></x-slot:footer>
    </x-ui.table>
--}}
@props(['empty' => false, 'emptyText' => 'ไม่พบข้อมูล'])

<div {{ $attributes->class('overflow-hidden rounded-lg border border-line bg-surface') }}>
    @if ($empty)
        <div class="px-6 py-12 text-center text-sm text-ink-500">
            {{ $emptyState ?? $emptyText }}
        </div>
    @else
        @isset($mobile)
            <ul class="divide-y divide-line sm:hidden">{{ $mobile }}</ul>
        @endisset

        <div @class(['overflow-x-auto', 'hidden sm:block' => isset($mobile)])>
            <table class="w-full text-left text-sm">
                <thead class="sticky top-0 z-10 bg-surface-muted text-xs font-medium text-ink-500">
                    <tr>{{ $head }}</tr>
                </thead>
                <tbody class="divide-y divide-line text-ink-800">
                    {{ $slot }}
                </tbody>
            </table>
        </div>
    @endif

    {{ $footer ?? '' }}
</div>
