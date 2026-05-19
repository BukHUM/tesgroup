@php
    $images = $attachments->filter(fn ($a) => $a->isImage() && $a->publicUrl());
    $docs = $attachments->filter(fn ($a) => ! $a->isImage());
@endphp
@if($images->isNotEmpty())
    <div class="mt-3 flex flex-wrap gap-2">
        @foreach($images as $file)
            <button type="button"
                    class="feedback-lightbox-trigger group relative block rounded-lg border border-gray-200 overflow-hidden bg-gray-50 hover:ring-2 hover:ring-primary-400 focus:outline-none focus:ring-2 focus:ring-primary-500"
                    data-lightbox-src="{{ $file->publicUrl() }}"
                    data-lightbox-title="{{ $file->original_name }}"
                    title="คลิกเพื่อขยาย">
                <img src="{{ $file->publicUrl() }}" alt="{{ $file->original_name }}"
                     class="h-28 w-auto max-w-[220px] object-cover">
                <span class="absolute inset-x-0 bottom-0 bg-black/50 text-white text-[10px] py-1 px-2 opacity-0 group-hover:opacity-100 transition-opacity truncate">
                    คลิกเพื่อขยาย
                </span>
            </button>
        @endforeach
    </div>
@endif
@if($docs->isNotEmpty())
    <ul class="mt-2 space-y-1 {{ $images->isNotEmpty() ? '' : 'mt-3' }}">
        @foreach($docs as $file)
            <li>
                <a href="{{ route('feedback.attachments.download', $file) }}"
                   class="text-sm text-primary-600 hover:text-primary-900 inline-flex items-center gap-1">
                    <i class="fas fa-file-pdf text-red-500"></i>
                    {{ $file->original_name }}
                </a>
            </li>
        @endforeach
    </ul>
@endif
