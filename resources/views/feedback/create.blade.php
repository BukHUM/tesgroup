@extends('layouts.app')

@section('title', 'แจ้งปัญหา / ขอฟีเจอร์ - TES Group')

@section('content')
<div class="p-6 max-w-3xl mx-auto">
    <div class="mb-8 flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 mb-2">แจ้งปัญหา / ขอฟีเจอร์</h2>
            <p class="text-gray-600">อธิบายปัญหาหรือไอเดียให้ทีมพัฒนา — ติดตามสถานะได้ที่เมนู “คำขอของฉัน”</p>
        </div>
        <a href="{{ route('feedback.mine') }}" class="text-sm text-blue-600 hover:text-blue-800 whitespace-nowrap">
            <i class="fas fa-list mr-1"></i>คำขอของฉัน
        </a>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <form action="{{ route('feedback.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">ประเภท *</label>
                <div class="flex flex-wrap gap-4">
                    <label class="inline-flex items-center">
                        <input type="radio" name="type" value="bug" class="text-blue-600" {{ old('type') === 'bug' ? 'checked' : '' }} required>
                        <span class="ml-2 text-sm text-gray-700">แจ้ง Bug</span>
                    </label>
                    <label class="inline-flex items-center">
                        <input type="radio" name="type" value="feature" class="text-blue-600" {{ old('type', 'feature') === 'feature' ? 'checked' : '' }}>
                        <span class="ml-2 text-sm text-gray-700">ขอฟีเจอร์</span>
                    </label>
                </div>
                @error('type')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="subject" class="block text-sm font-medium text-gray-700 mb-2">หัวข้อ *</label>
                <input type="text" id="subject" name="subject" value="{{ old('subject') }}"
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-1 focus:ring-blue-500 @error('subject') border-red-500 @enderror"
                       placeholder="สั้นๆ ว่าปัญหาหรือฟีเจอร์คืออะไร" required maxlength="255">
                @error('subject')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="body" class="block text-sm font-medium text-gray-700 mb-2">รายละเอียด *</label>
                <textarea id="body" name="body" rows="8" required maxlength="10000"
                          class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-1 focus:ring-blue-500 @error('body') border-red-500 @enderror"
                          placeholder="ขั้นตอนที่ทำ, ผลที่คาดหวัง, สิ่งที่เกิดขึ้นจริง (ถ้าเป็น bug)">{{ old('body') }}</textarea>
                @error('body')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="priority" class="block text-sm font-medium text-gray-700 mb-2">ความสำคัญ</label>
                <select id="priority" name="priority" class="w-full md:w-64 px-4 py-2 border border-gray-300 rounded-lg focus:ring-1 focus:ring-blue-500">
                    <option value="low" {{ old('priority') === 'low' ? 'selected' : '' }}>ต่ำ</option>
                    <option value="normal" {{ old('priority', 'normal') === 'normal' ? 'selected' : '' }}>ปกติ</option>
                    <option value="high" {{ old('priority') === 'high' ? 'selected' : '' }}>สูง</option>
                </select>
                @error('priority')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="page_url" class="block text-sm font-medium text-gray-700 mb-2">หน้าที่เกี่ยวข้อง (ถ้ามี)</label>
                <input type="text" id="page_url" name="page_url" value="{{ old('page_url', $pageUrl ?? '') }}"
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-1 focus:ring-blue-500 @error('page_url') border-red-500 @enderror"
                       placeholder="https://...">
                @error('page_url')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="attachments" class="block text-sm font-medium text-gray-700 mb-2">แนบไฟล์ (ถ้ามี)</label>
                <input type="file" id="attachments" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,image/*,application/pdf"
                       class="block w-full text-sm text-gray-600 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 @error('attachments') border-red-500 @enderror @error('attachments.*') border-red-500 @enderror">
                <p class="mt-1 text-xs text-gray-500">รองรับ JPEG, PNG, GIF, WebP, PDF — สูงสุด 5 ไฟล์ ไฟล์ละไม่เกิน 5 MB</p>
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

            <div class="flex justify-end gap-3 pt-4 border-t border-gray-200">
                <a href="{{ route('dashboard') }}" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">ยกเลิก</a>
                <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                    <i class="fas fa-paper-plane mr-2"></i>ส่งคำขอ
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
