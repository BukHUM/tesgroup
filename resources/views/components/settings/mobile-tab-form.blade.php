@props(['tab', 'tabLabel'])

<form method="POST" action="{{ route('settings.mobile.update') }}" id="mobile-settings-form">
    @csrf
    <input type="hidden" name="_tab" value="{{ $tab }}">

    <div class="rounded-lg border border-gray-200 bg-white shadow-sm overflow-x-hidden">
        <div class="border-b border-gray-200 bg-slate-50 px-4 py-3 md:px-6">
            <p class="text-sm text-gray-600">
                แก้ไขเฉพาะแท็บ <strong>{{ $tabLabel }}</strong> — กดบันทึกด้านล่าง (ไม่กระทบแท็บอื่น)
            </p>
        </div>

        <div class="p-4 md:p-6">
            {{ $slot }}
        </div>

        <div class="flex flex-col-reverse gap-3 border-t border-gray-200 bg-gray-50/90 px-4 py-4 sm:flex-row sm:justify-end md:px-6">
            <a href="{{ route('settings.mobile.index', ['tab' => $tab]) }}"
               class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                รีเซ็ต
            </a>
            <button type="submit"
                    class="inline-flex items-center justify-center rounded-md bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700">
                <i class="fas fa-save mr-1.5"></i>บันทึกแท็บ «{{ $tabLabel }}»
            </button>
        </div>
    </div>
</form>
