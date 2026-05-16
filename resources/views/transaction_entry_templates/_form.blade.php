@php
    $fc = 'w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500';
@endphp

<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
    <div>
        <label for="template_type" class="mb-1 block text-sm font-medium text-gray-700">ประเภท <span class="text-red-500">*</span></label>
        <select id="template_type" name="template_type" class="{{ $fc }}" required>
            @foreach($types as $value => $label)
                <option value="{{ $value }}" {{ old('template_type', $template->template_type) === $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        @error('template_type')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="code" class="mb-1 block text-sm font-medium text-gray-700">รหัส (code)</label>
        <input type="text" id="code" name="code" value="{{ old('code', $template->code) }}" maxlength="64" class="{{ $fc }}" placeholder="เว้นว่างได้สำหรับแถวหัวข้อ — เลือก —">
        <p class="mt-1 text-xs text-gray-500">ถ้ามีค่า ต้องไม่ซ้ำในประเภทเดียวกัน</p>
        @error('code')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </div>
    <div class="md:col-span-2">
        <label for="label" class="mb-1 block text-sm font-medium text-gray-700">ชื่อที่แสดงในรายการ <span class="text-red-500">*</span></label>
        <input type="text" id="label" name="label" value="{{ old('label', $template->label) }}" maxlength="255" class="{{ $fc }}" required>
        @error('label')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="plan_group" class="mb-1 block text-sm font-medium text-gray-700">กลุ่มแผน (plan_group)</label>
        <input type="text" id="plan_group" name="plan_group" value="{{ old('plan_group', $template->plan_group) }}" maxlength="40" class="{{ $fc }}" placeholder="เช่น FREQ_DAILY">
        @error('plan_group')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="plan_id" class="mb-1 block text-sm font-medium text-gray-700">รหัสแผน (plan_id)</label>
        <input type="number" id="plan_id" name="plan_id" value="{{ old('plan_id', $template->plan_id !== null ? $template->plan_id : '') }}" min="0" class="{{ $fc }}" placeholder="ว่างได้">
        @error('plan_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </div>
    <div class="md:col-span-2">
        <label for="description" class="mb-1 block text-sm font-medium text-gray-700">คำอธิบาย / คำแนะนำ</label>
        <textarea id="description" name="description" rows="3" maxlength="2000" class="{{ $fc }}" placeholder="รอบเก็บ: คำแนะใต้ dropdown แผนงาน: ข้อความอธิบายวันแผน">{{ old('description', $template->description) }}</textarea>
        @error('description')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="sort_order" class="mb-1 block text-sm font-medium text-gray-700">ลำดับแสดง <span class="text-red-500">*</span></label>
        <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $template->sort_order ?? 0) }}" min="0" max="999999" class="{{ $fc }}" required>
        @error('sort_order')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="inactive" class="mb-1 block text-sm font-medium text-gray-700">สถานะ <span class="text-red-500">*</span></label>
        <select id="inactive" name="inactive" class="{{ $fc }}" required>
            <option value="0" {{ (string) old('inactive', $template->inactive) === '0' ? 'selected' : '' }}>ใช้งาน</option>
            <option value="1" {{ (string) old('inactive', $template->inactive) === '1' ? 'selected' : '' }}>ปิดใช้งาน</option>
        </select>
        @error('inactive')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </div>
</div>
