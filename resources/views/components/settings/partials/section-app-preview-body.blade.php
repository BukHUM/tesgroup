@php
    /** @var bool $hasImage */
    /** @var string|null $imageUrl */
    /** @var string $alt */
    /** @var string $caption */
    /** @var array<int, string> $impacts */
    /** @var bool $compact */
@endphp

<div class="mx-auto w-full {{ $compact ? 'max-w-[11rem]' : 'max-w-[12.5rem]' }}">
    <div class="relative mx-auto overflow-hidden rounded-[1.35rem] border-[3px] border-slate-800 bg-slate-900 shadow-md ring-1 ring-slate-300/60">
        <div class="absolute left-1/2 top-1.5 z-10 h-1 w-10 -translate-x-1/2 rounded-full bg-slate-700" aria-hidden="true"></div>
        @if($hasImage && $imageUrl)
            <button type="button"
                    class="tes-image-lightbox block w-full cursor-zoom-in focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2"
                    data-lightbox-src="{{ $imageUrl }}"
                    data-lightbox-title="{{ $alt }}"
                    title="คลิกเพื่อขยาย">
                <img src="{{ $imageUrl }}"
                     alt="{{ $alt }}"
                     class="aspect-[9/16] w-full object-cover object-top bg-slate-100"
                     loading="lazy"
                     width="360"
                     height="640">
            </button>
        @else
            <div class="flex aspect-[9/16] w-full flex-col items-center justify-center gap-2 bg-gradient-to-b from-slate-100 to-slate-200 px-3 text-center">
                <i class="fas fa-mobile-screen text-2xl text-slate-400" aria-hidden="true"></i>
                <p class="text-[11px] font-medium leading-snug text-slate-600">{{ $alt }}</p>
                <p class="text-[10px] leading-snug text-slate-400">รอใส่ screenshot</p>
            </div>
        @endif
    </div>
</div>

@if($caption !== '')
    <p class="mt-2 text-xs font-medium leading-snug text-slate-800">{{ $caption }}</p>
@endif

@if($impacts !== [])
    <ul class="mt-2 space-y-1.5 text-[11px] leading-relaxed text-slate-600">
        @foreach($impacts as $line)
            <li class="flex gap-1.5">
                <span class="mt-1.5 h-1 w-1 shrink-0 rounded-full bg-primary-500" aria-hidden="true"></span>
                <span>{{ $line }}</span>
            </li>
        @endforeach
    </ul>
@endif
