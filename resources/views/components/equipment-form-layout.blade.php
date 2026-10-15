{{-- Two-column create/edit shell for equipment forms (main 8 + aside 4).
     Parent should extract(EquipmentFormFieldClasses::tokens()) in the same view before this component. --}}
@props([])

<div {{ $attributes->class('grid grid-cols-1 items-start xl:grid-cols-12') }}>
    <div class="order-2 xl:order-1 xl:col-span-8">
        <div class="flex flex-col gap-4 pt-4 pb-4 sm:pt-5 sm:pb-5">
            {{ $main }}
        </div>
    </div>

    <aside class="order-1 border-b border-gray-200/80 bg-slate-50/40 xl:order-2 xl:col-span-4 xl:border-b-0 xl:border-l xl:border-gray-200/80">
        <div class="flex flex-col gap-4 pt-4 pb-4 sm:pt-5 sm:pb-5">
            {{ $aside }}
        </div>
    </aside>
</div>
