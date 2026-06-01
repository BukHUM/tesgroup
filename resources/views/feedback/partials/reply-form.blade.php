@php
    $maxFiles = (int) config('feedback.attachments.max_per_ticket', 5);
    $maxImageMb = round(config('feedback.attachments.max_image_bytes', 5 * 1024 * 1024) / 1024 / 1024);
    $maxDocMb = round(config('feedback.attachments.max_document_bytes', 15 * 1024 * 1024) / 1024 / 1024);
@endphp
<div id="reply" class="border-t border-gray-200 bg-white p-5">
    <div class="flex items-center gap-2 mb-4">
        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-amber-100 text-amber-600">
            <i class="fas fa-comment-dots text-sm"></i>
        </span>
        <h4 class="text-sm font-semibold text-gray-900">
            @if($isAdmin)
                ความคิดเห็น / อัปเดตสถานะ / มอบหมาย
            @else
                ส่งข้อความเพิ่มเติม
            @endif
        </h4>
    </div>

    @php
        $currentStatus = old('status', $ticket->status);
        $currentAssignee = old('assigned_to', $ticket->assigned_to);
    @endphp
    <form id="feedback-reply-form" action="{{ route('feedback.show', $ticket, false) }}" method="POST" enctype="multipart/form-data" class="space-y-4"
          data-reply-url="{{ route('feedback.show', $ticket, false) }}"
          data-reply-check-url="{{ route('feedback.reply-check', $ticket, false) }}"
          data-activity-count="{{ $ticket->activities->count() }}"
          data-ticket-status="{{ $ticket->status }}"
          data-ticket-assignee="{{ $ticket->assigned_to ?? '' }}">
        @csrf

        @if($isAdmin)
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="status" class="block text-xs font-medium text-gray-600 mb-1">เปลี่ยนสถานะ (ถ้าต้องการ)</label>
                    <select id="status" name="status"
                            class="tes-input w-full border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white">
                        @foreach(\App\Models\FeedbackTicket::statuses() as $key => $label)
                            <option value="{{ $key }}" @selected($currentStatus === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="assigned_to" class="block text-xs font-medium text-gray-600 mb-1">มอบหมายให้</label>
                    <select id="assigned_to" name="assigned_to"
                            class="tes-input w-full border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white @error('assigned_to') border-red-500 @enderror">
                        @if(! $currentAssignee)
                            <option value="" disabled @selected(true)>เลือกผู้รับผิดชอบ</option>
                        @endif
                        @foreach($assignableUsers ?? [] as $staff)
                            <option value="{{ $staff->id }}" @selected((string) $currentAssignee === (string) $staff->id)>
                                {{ $staff->name ?? $staff->uname }}
                            </option>
                        @endforeach
                    </select>
                    @error('assigned_to')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        @endif

        <div>
            <label for="message" class="block text-xs font-medium text-gray-600 mb-1">ข้อความ</label>
            <textarea id="message" name="message" rows="4" maxlength="5000"
                      class="tes-input w-full px-4 py-3 border border-gray-300 rounded-lg text-sm @error('message') border-red-500 @enderror"
                      placeholder="{{ $isAdmin ? 'อธิบายความคืบหน้าให้ผู้แจ้งทราบ...' : 'พิมพ์ข้อความเพิ่มเติม...' }}">{{ old('message') }}</textarea>
            <p class="mt-1 text-xs text-gray-500">วางรูปจากคลิปบอร์ด (Ctrl+V) ในช่องนี้ได้</p>
            @error('message')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        @if($remainingAttachments > 0)
            <div>
                <p class="text-sm font-medium text-gray-900 mb-1">แนบไฟล์</p>
                <p class="text-xs text-gray-500 mb-2">
                    สูงสุด {{ $remainingAttachments }} ไฟล์ (รวมไม่เกิน {{ $maxFiles }} ต่อคำขอ)
                    — รูปไม่เกิน {{ $maxImageMb }} MB (ย่ออัตโนมัติ) · PDF ไม่เกิน {{ $maxDocMb }} MB
                </p>
                <div id="feedback-dropzone"
                     data-max="{{ $maxFiles }}"
                     data-existing="{{ $ticket->attachments->count() }}"
                     class="relative border-2 border-dashed border-gray-300 rounded-xl bg-gray-50/80 px-4 py-8 text-center transition-colors hover:border-primary-400 hover:bg-primary-50/30 cursor-pointer">
                    <input type="file" id="attachments" name="attachments[]" multiple class="sr-only"
                           accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,image/*,application/pdf">
                    <div class="pointer-events-none">
                        <span class="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-primary-100 text-primary-600 mb-3">
                            <i class="fas fa-cloud-upload-alt text-xl"></i>
                        </span>
                        <p class="text-sm font-medium text-gray-900">ลากไฟล์มาวางที่นี่</p>
                        <p class="text-xs text-gray-500 mt-1">หรือคลิกเพื่อเลือกไฟล์</p>
                    </div>
                </div>
                <div id="feedback-pending-files" class="mt-3 flex flex-wrap gap-2 hidden"></div>
            </div>
        @endif

        <div class="flex justify-end">
            <button type="submit" id="feedback-reply-submit"
                    class="px-5 py-2.5 bg-primary-600 text-white text-sm font-medium rounded-lg hover:bg-primary-700 disabled:opacity-60 disabled:cursor-not-allowed">
                <i class="fas fa-paper-plane mr-2"></i>ส่ง
            </button>
        </div>
    </form>
</div>
