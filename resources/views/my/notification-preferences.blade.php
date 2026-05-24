@extends('layouts.app')

@section('title', 'การแจ้งเตือนของฉัน - TES Group')

@section('content')
<div class="p-6 max-w-4xl mx-auto">
    <div class="mb-8">
        <h2 class="text-2xl font-bold text-gray-900 mb-2">การแจ้งเตือนของฉัน</h2>
        <p class="text-gray-600 text-sm">
            เลือกช่องทางและประเภทที่ต้องการรับ — การตั้งค่าระดับระบบยังเป็นหลัก
            @if(auth()->user()->hasWebPermission('settings'))
                (<a href="{{ route('settings.notifications.index') }}" class="text-primary-600 hover:underline">ตั้งค่าระบบ</a>)
            @endif
        </p>
    </div>

    @if(session('success'))
        <div class="mb-4 p-4 rounded-lg bg-green-50 border border-green-200 text-green-800 text-sm">
            {{ session('success') }}
        </div>
    @endif

    <form method="POST" action="{{ route('my.notification-preferences.update') }}" class="space-y-6">
        @csrf

        @foreach(['web' => 'กระดิ่งในเว็บ', 'email' => 'อีเมล'] as $channel => $channelLabel)
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 bg-gray-50 border-b border-gray-200">
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="hidden" name="{{ $channel }}_master" value="0">
                        <input type="checkbox" name="{{ $channel }}_master" value="1"
                               class="rounded border-gray-300 text-primary-600 channel-master"
                               data-channel="{{ $channel }}"
                               {{ ($prefs[$channel]['*'] ?? true) ? 'checked' : '' }}>
                        <span class="font-semibold text-gray-900">รับ{{ $channelLabel }}</span>
                    </label>
                    <p class="text-xs text-gray-500 mt-2 ml-7">ปิดทั้งช่องทาง = ไม่รับเลยในช่องทางนี้</p>
                </div>
                <div class="p-6 space-y-3 channel-events" data-channel="{{ $channel }}">
                    @php
                        $grouped = [];
                        foreach ($events as $eventKey => $event) {
                            if (! in_array($channel, $event['channels'] ?? [], true)) {
                                continue;
                            }
                            $grouped[$event['group'] ?? 'other'][$eventKey] = $event;
                        }
                    @endphp
                    @foreach($grouped as $groupKey => $groupEvents)
                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">{{ $eventGroups[$groupKey] ?? $groupKey }}</p>
                        @foreach($groupEvents as $eventKey => $event)
                            <label class="flex items-center gap-3 py-1 cursor-pointer">
                                <input type="hidden" name="{{ $channel }}_events[{{ $eventKey }}]" value="0">
                                <input type="checkbox" name="{{ $channel }}_events[{{ $eventKey }}]" value="1"
                                       class="rounded border-gray-300 text-primary-600 event-check"
                                       data-channel="{{ $channel }}"
                                       {{ ($prefs[$channel][$eventKey] ?? true) ? 'checked' : '' }}>
                                <span class="text-sm text-gray-800">{{ $event['label'] ?? $eventKey }}</span>
                            </label>
                        @endforeach
                    @endforeach
                </div>
            </div>
        @endforeach

        <div class="flex justify-end">
            <button type="submit" class="px-5 py-2 rounded-lg bg-primary-600 text-white hover:bg-primary-700 text-sm font-medium">
                <i class="fas fa-save mr-1"></i>บันทึก
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
document.querySelectorAll('.channel-master').forEach(master => {
    const channel = master.dataset.channel;
    const sync = () => {
        const on = master.checked;
        document.querySelectorAll('.event-check[data-channel="' + channel + '"]').forEach(cb => {
            cb.disabled = !on;
            cb.closest('label').classList.toggle('opacity-50', !on);
        });
    };
    master.addEventListener('change', sync);
    sync();
});
</script>
@endpush
@endsection
