@php
    $lineCreateMode = $lineCreateMode ?? empty($hospital);
    $hospital = $hospital ?? null;
    $lineRecipients = $lineCreateMode ? collect() : ($hospital->lineRecipients ?? collect());
    $hasCoords = filled(old('latitude', $hospital->latitude ?? null))
        && filled(old('longitude', $hospital->longitude ?? null));
    $globalNearKm = config('line.near_distance_km', 3);
    $fl = $fl ?? 'mb-2 block text-sm font-medium text-gray-700';
    $flSm = $flSm ?? 'mb-2 block text-xs font-medium text-gray-600';
    $fh = $fh ?? 'mt-2 text-[11px] leading-relaxed text-gray-500';
    $fe = $fe ?? 'mt-1.5 text-sm text-red-600';
    $fStack = $fStack ?? 'space-y-5';

    $stashedLineRecipients = [];
    if ($lineCreateMode && old('line_recipients_json')) {
        $decoded = json_decode(old('line_recipients_json'), true);
        if (is_array($decoded)) {
            foreach ($decoded as $row) {
                if (is_array($row) && filled($row['line_user_id'] ?? null)) {
                    $stashedLineRecipients[] = $row;
                }
            }
        }
    }
@endphp
<div id="line-notify-section"
     class="{{ $fStack }}"
     @if($lineCreateMode) data-line-create-mode="1" @endif
     data-line-pending-refresh-url="{{ $lineCreateMode ? route('hospitals.line-pending-links') : route('hospitals.line-pending-links.hospital', $hospital->id) }}"
     @unless($lineCreateMode)
         data-line-store-url="{{ route('hospitals.line-recipients.store', $hospital->id) }}"
         data-line-test-url="{{ route('hospitals.line-test-push', $hospital->id) }}"
     @endunless>
    <p class="text-xs leading-relaxed text-gray-600">
        แจ้งสถานะการเก็บขนให้เจ้าหน้าที่โรงพยาบาลที่ผูก LINE Official แล้ว
        (ระยะใกล้ถึงค่าเริ่มต้น {{ $globalNearKm }} กม. ถ้าไม่ระบุเฉพาะราย)
        @if($lineCreateMode)
            <span class="mt-2 block text-amber-800">เลือกจาก「LINE รอผูก」แล้วกด「ใช้รายนี้」 — บันทึกพร้อมกด「บันทึกข้อมูล」</span>
        @else
            <span class="mt-2 block text-gray-600">เลือกจาก「LINE รอผูก」แล้วกด「ใช้รายนี้」เพื่อเพิ่มผู้รับ</span>
        @endif
    </p>

    @if($lineCreateMode)
        <input type="hidden" name="line_recipients_json" id="line_recipients_json" value="{{ old('line_recipients_json', '[]') }}">
    @endif

    <input type="hidden" name="line_notify_enabled" value="1">

    <div class="max-w-xs">
        <label for="line_near_distance_km" class="{{ $flSm }}">
            ระยะแจ้ง &quot;ใกล้ถึง&quot; (กม.) <span class="font-normal text-gray-500">ว่าง = global ({{ $globalNearKm }})</span>
        </label>
        <input type="number" step="0.1" min="0.5" max="50" id="line_near_distance_km" name="line_near_distance_km"
               value="{{ old('line_near_distance_km', $hospital->line_near_distance_km ?? null) }}"
               class="{{ $fc ?? 'w-full rounded-md border border-gray-300 px-3 py-2.5 text-sm' }}"
               placeholder="{{ $globalNearKm }}">
        <p class="{{ $fh }}">ระบบแจ้งเตือน LINE ให้ผู้รับที่ผูกไว้โดยอัตโนมัติ</p>
    </div>

    @if(! $hasCoords)
        <div class="rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-900">
            <i class="fas fa-exclamation-triangle mr-1"></i>
            เปิดแจ้ง LINE แต่ยังไม่มีพิกัด — ระบบจะข้ามแจ้ง &quot;ใกล้จะถึง&quot; จนกว่าจะกรอกละติจูด/ลองจิจูด
        </div>
    @endif

    @isset($linePendingLinks)
        <div id="line-pending-toolbar" class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">LINE รอผูก (ทักหา OA แล้ว)</p>
            <button type="button"
                    id="line-pending-refresh-btn"
                    class="inline-flex items-center rounded-md border border-gray-300 bg-white px-2.5 py-1 text-xs font-medium text-gray-700 shadow-sm hover:bg-gray-50 disabled:opacity-50"
                    title="ดึงรายการล่าสุดจากระบบ (หลังลูกค้าทัก LINE)">
                <i class="fas fa-sync-alt mr-1" id="line-pending-refresh-icon"></i>รีเฟรช
            </button>
        </div>
        @if($linePendingLinks->isEmpty())
            <div id="line-pending-empty-hint" class="mt-2 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-950">
                <p class="font-medium">ยังไม่มี LINE รอผูก</p>
                <p class="mt-2">หลังลูกค้า Add Friend + ส่งข้อความ → กด「รีเฟรช」ด้านบน</p>
            </div>
        @endif
        @if($linePendingLinks->isNotEmpty())
            <div id="line-pending-panel" class="mt-2 rounded-md border border-gray-200 bg-white px-4 py-3">
                <ul id="line-pending-list" class="max-h-40 space-y-3 overflow-y-auto text-sm text-gray-700">
                    @foreach($linePendingLinks as $pending)
                        <li class="line-pending-item flex flex-wrap items-center gap-3 rounded-md border border-gray-100 bg-gray-50/80 px-3 py-2.5"
                            data-line-user-id="{{ $pending->line_user_id }}"
                            data-display-name="{{ $pending->display_name }}"
                            data-line-picture-url="{{ $pending->line_picture_url }}"
                            data-last-seen-at="{{ $pending->last_seen_at?->format('d/m/Y H:i') }}">
                            @include('hospitals.partials.line-profile-avatar', [
                                'src' => $pending->line_picture_url,
                                'title' => $pending->display_name ?: $pending->line_user_id,
                                'size' => 'h-8 w-8',
                            ])
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-gray-900 truncate">{{ $pending->display_name ?: '(ยังดึงชื่อไม่ได้)' }}</p>
                                <code class="block truncate text-[11px] text-gray-500">{{ $pending->line_user_id }}</code>
                            </div>
                            <button type="button" class="line-use-pending shrink-0 text-xs font-medium text-primary-600 hover:underline"
                                    data-user-id="{{ $pending->line_user_id }}"
                                    data-display-name="{{ $pending->display_name }}">ใช้รายนี้</button>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    @endisset

    <div class="rounded-lg border border-gray-200 bg-white p-4 sm:p-5">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <p class="text-sm font-medium text-gray-800">ผู้รับแจ้งเตือน LINE</p>
            @unless($lineCreateMode)
                <button type="button"
                        id="line-test-push"
                        class="inline-flex items-center rounded-md border border-gray-300 bg-white px-2.5 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50">
                    <i class="fas fa-paper-plane mr-1"></i>ทดสอบส่ง
                </button>
            @endunless
        </div>
        <ul id="line-recipients-list" class="space-y-3">
            @if($lineCreateMode)
                @forelse($stashedLineRecipients as $recipient)
                    <li class="line-recipient-item line-recipient-local flex flex-wrap items-center justify-between gap-3 rounded-md border border-gray-100 bg-gray-50 px-3 py-2.5 text-sm"
                        data-line-user-id="{{ $recipient['line_user_id'] }}"
                        data-display-name="{{ $recipient['display_name'] ?? '' }}"
                        data-line-picture-url="{{ $recipient['line_picture_url'] ?? '' }}">
                        <div class="flex min-w-0 items-center gap-2">
                            @include('hospitals.partials.line-profile-avatar', [
                                'src' => $recipient['line_picture_url'] ?? null,
                                'title' => ($recipient['display_name'] ?? '') ?: $recipient['line_user_id'],
                                'size' => 'h-8 w-8',
                            ])
                            <div class="min-w-0">
                                <span class="font-medium text-gray-900">{{ $recipient['display_name'] ?? '—' }}</span>
                                <code class="block text-xs text-gray-500">{{ $recipient['line_user_id'] }}</code>
                            </div>
                        </div>
                        <button type="button" class="line-remove-recipient text-red-600 hover:text-red-800">
                            <i class="fas fa-trash-alt"></i> ลบ
                        </button>
                    </li>
                @empty
                    <li id="line-recipients-empty" class="text-sm text-gray-500">ยังไม่มีผู้รับ — กด「ใช้รายนี้」จากรายการ LINE รอผูก</li>
                @endforelse
            @else
                @forelse($lineRecipients as $recipient)
                    <li class="line-recipient-item flex flex-wrap items-center justify-between gap-3 rounded-md border border-gray-100 bg-gray-50 px-3 py-2.5 text-sm"
                        data-recipient-id="{{ $recipient->id }}"
                        data-line-user-id="{{ $recipient->line_user_id }}"
                        data-display-name="{{ $recipient->display_name }}"
                        data-line-picture-url="{{ $recipient->line_picture_url }}">
                        <div class="flex min-w-0 items-center gap-2">
                            @include('hospitals.partials.line-profile-avatar', [
                                'src' => $recipient->line_picture_url,
                                'title' => $recipient->display_name ?: $recipient->line_user_id,
                                'size' => 'h-8 w-8',
                            ])
                            <div class="min-w-0">
                                <span class="font-medium text-gray-900">{{ $recipient->display_name ?: '—' }}</span>
                                <code class="block text-xs text-gray-500">{{ $recipient->line_user_id }}</code>
                            </div>
                            <span class="rounded bg-gray-200 px-1.5 py-0.5 text-xs">{{ $recipient->role }}</span>
                        </div>
                        <button type="button" class="line-remove-recipient text-red-600 hover:text-red-800"
                                data-url="{{ route('hospitals.line-recipients.destroy', [$hospital->id, $recipient->id]) }}">
                            <i class="fas fa-trash-alt"></i> ลบ
                        </button>
                    </li>
                @empty
                    <li id="line-recipients-empty" class="text-sm text-gray-500">ยังไม่มีผู้รับ — กด「ใช้รายนี้」จากรายการ LINE รอผูก</li>
                @endforelse
            @endif
        </ul>
    </div>
</div>
