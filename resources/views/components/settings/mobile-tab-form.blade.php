@props(['tab', 'tabLabel'])

<form method="POST" action="{{ route('settings.mobile.update') }}" id="mobile-settings-form">
    @csrf
    <input type="hidden" name="_tab" value="{{ $tab }}">

    <div class="rounded-lg border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 bg-slate-50 px-4 py-3 md:px-6">
            <p class="text-sm text-gray-600">
                แก้ไขเฉพาะแท็บ <strong>{{ $tabLabel }}</strong> — กดบันทึกด้านล่าง (ไม่กระทบแท็บอื่น)
            </p>
        </div>

        <div class="p-4 pb-24 md:p-6 md:pb-28">
            {{ $slot }}
        </div>

        <div class="sticky bottom-0 z-20 flex flex-col-reverse gap-3 rounded-b-lg border-t border-gray-200 bg-white/95 px-4 py-4 shadow-[0_-8px_24px_-8px_rgba(15,23,42,0.12)] backdrop-blur-md sm:flex-row sm:justify-end md:px-6">
            <a href="{{ route('settings.mobile.index', ['tab' => $tab]) }}"
               class="inline-flex cursor-pointer items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50">
                รีเซ็ต
            </a>
            <button type="submit"
                    class="inline-flex cursor-pointer items-center justify-center rounded-md border-0 bg-primary-600 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-primary-700">
                <i class="fas fa-save mr-1.5" aria-hidden="true"></i>บันทึก
            </button>
        </div>
    </div>
</form>
