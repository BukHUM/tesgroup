@php
    $avatarUrl = $user?->webAvatarUrl();
    $avatarTitle = $title ?? $user?->display_name ?? 'รูปพนักงาน';
@endphp

<div class="group relative aspect-square w-full overflow-hidden rounded-xl border border-sky-200/80 bg-sky-50 shadow-sm ring-1 ring-sky-100">
    @if($avatarUrl)
        <button type="button"
                class="tes-image-lightbox relative h-full w-full cursor-zoom-in focus:outline-none focus:ring-2 focus:ring-sky-400 focus:ring-offset-2"
                data-lightbox-src="{{ $avatarUrl }}"
                data-lightbox-title="{{ $avatarTitle }}"
                data-no-row-nav
                title="คลิกดูรูปใหญ่"
                aria-label="ดูรูปพนักงาน {{ $avatarTitle }}">
            <img src="{{ $avatarUrl }}"
                 alt="{{ $avatarTitle }}"
                 class="h-full w-full object-cover"
                 width="400"
                 height="400"
                 loading="lazy">
            <span class="pointer-events-none absolute inset-x-0 bottom-0 flex justify-center bg-gradient-to-t from-black/50 to-transparent px-3 py-3 opacity-0 transition group-hover:opacity-100">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-black/40 px-2.5 py-1 text-xs font-medium text-white backdrop-blur-sm">
                    <i class="fas fa-magnifying-glass-plus text-[10px]"></i>ดูรูปใหญ่
                </span>
            </span>
        </button>
    @else
        <div class="flex h-full w-full flex-col items-center justify-center gap-2 text-sky-300/90">
            <i class="fas fa-user text-6xl"></i>
            <span class="text-xs text-sky-400/80">ยังไม่มีรูป</span>
        </div>
    @endif
</div>
