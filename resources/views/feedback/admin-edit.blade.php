@extends('layouts.app')

@section('title', 'แก้ไขคำขอ #' . $ticket->id . ' - TES Group')

@section('content')
<div class="p-6 max-w-3xl mx-auto">
    <div class="mb-6">
        <a href="{{ route('feedback.admin.index') }}" class="text-sm text-gray-600 hover:text-gray-900">
            <i class="fas fa-arrow-left mr-1"></i>กลับรายการแอดมิน
        </a>
    </div>

    @if(session('success'))
        <div class="mb-4 p-4 bg-green-50 border border-green-200 text-green-800 rounded-lg text-sm">{{ session('success') }}</div>
    @endif

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
        <p class="text-sm text-gray-500">คำขอ #{{ $ticket->id }}</p>
        <h2 class="text-lg font-semibold text-gray-900 mt-1">{{ $ticket->subject }}</h2>
        <p class="text-sm text-gray-600 mt-2">ผู้แจ้ง: {{ $ticket->reporterLabel() }}</p>
        <a href="{{ route('feedback.show', $ticket) }}" class="text-sm text-blue-600 hover:underline mt-2 inline-block">เปิดมุมมองผู้ใช้</a>
    </div>

    @if($ticket->attachments->isNotEmpty())
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
        <h3 class="text-sm font-medium text-gray-700 mb-3">ไฟล์แนบทั้งหมด</h3>
        <ul class="space-y-2">
            @foreach($ticket->attachments as $file)
                <li class="flex flex-wrap items-center justify-between gap-2 text-sm border border-gray-100 rounded-lg px-3 py-2 bg-gray-50">
                    <span class="text-gray-900 truncate max-w-[45%]">{{ $file->original_name }}</span>
                    <div class="flex flex-wrap items-center gap-3 shrink-0">
                        <a href="{{ route('feedback.attachments.download', $file) }}" class="text-blue-600 hover:text-blue-800">
                            <i class="fas fa-download mr-1"></i>ดาวน์โหลด
                        </a>
                        @can('delete', $file)
                            <form action="{{ route('feedback.attachments.destroy', $file) }}" method="POST" class="inline"
                                  onsubmit="return confirm('ลบไฟล์นี้?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 hover:text-red-800">
                                    <i class="fas fa-trash-alt mr-1"></i>ลบ
                                </button>
                            </form>
                        @endcan
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
    @endif

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <form action="{{ route('feedback.admin.update', $ticket) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <div>
                <label for="status" class="block text-sm font-medium text-gray-700 mb-2">สถานะ *</label>
                <select id="status" name="status" class="w-full md:w-64 px-4 py-2 border border-gray-300 rounded-lg @error('status') border-red-500 @enderror" required>
                    @foreach(\App\Models\FeedbackTicket::statuses() as $key => $label)
                        <option value="{{ $key }}" {{ old('status', $ticket->status) === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @error('status')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="admin_note" class="block text-sm font-medium text-gray-700 mb-2">ข้อความถึงผู้แจ้ง (แสดงในหน้ารายละเอียด)</label>
                <textarea id="admin_note" name="admin_note" rows="6" maxlength="5000"
                          class="w-full px-4 py-2 border border-gray-300 rounded-lg @error('admin_note') border-red-500 @enderror"
                          placeholder="อธิบายความคืบหน้า หรือสิ่งที่แก้แล้ว">{{ old('admin_note', $ticket->admin_note) }}</textarea>
                @error('admin_note')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="attachments" class="block text-sm font-medium text-gray-700 mb-2">แนบไฟล์เพิ่ม (ถ้ามี)</label>
                @php $remaining = max(0, 5 - $ticket->attachments->count()); @endphp
                @if($remaining > 0)
                    <input type="file" id="attachments" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,image/*,application/pdf"
                           class="block w-full text-sm text-gray-600 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                    <p class="mt-1 text-xs text-gray-500">เหลือช่องแนบได้อีก {{ $remaining }} ไฟล์ (รวมไม่เกิน 5 ไฟล์ต่อคำขอ) · JPEG, PNG, GIF, WebP, PDF ไฟล์ละไม่เกิน 5 MB</p>
                @else
                    <p class="text-sm text-amber-700 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2">ครบ 5 ไฟล์แล้ว — ลบไฟล์เก่าก่อนจึงจะแนบเพิ่มได้</p>
                @endif
                @error('attachments')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
                @foreach($errors->keys() as $errKey)
                    @if(\Illuminate\Support\Str::startsWith($errKey, 'attachments.'))
                        @foreach($errors->get($errKey) as $message)
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @endforeach
                    @endif
                @endforeach
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-gray-200">
                @include('feedback.partials.delete-ticket-form', [
                    'ticket' => $ticket,
                    'showIcon' => true,
                    'label' => 'ลบคำขอทั้งเคส',
                    'buttonClass' => 'text-sm text-red-600 hover:text-red-800',
                ])
                <div class="flex gap-3 ml-auto">
                    <a href="{{ route('feedback.admin.index') }}" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">ยกเลิก</a>
                    <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">บันทึก</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
