<div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-6">
    <div class="p-6 border-b border-gray-200">
        <h3 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
            <i class="fas fa-broom text-slate-600"></i>
            การเก็บและล้างไฟล์ Log
        </h3>
        <p class="text-sm text-gray-600 mt-1">
            ไฟล์ใน <code class="text-xs bg-gray-100 px-1 rounded">storage/logs/*.log</code> ที่ไม่ได้แก้ไขเกินระยะเวลาจะถูกลบอัตโนมัติ
            (ทุกวัน 02:15 และเมื่อเปิดแท็บนี้)
        </p>
    </div>
    <div class="p-6 space-y-6">
        <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-end gap-4">
            <div class="w-full sm:w-56">
                <label for="appLogRetentionDays" class="block text-sm font-medium text-gray-700 mb-1">เก็บไฟล์ log</label>
                <select id="appLogRetentionDays"
                        class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    @foreach($appLogRetentionOptions as $days)
                        <option value="{{ $days }}" {{ (int) $appLogRetentionDays === (int) $days ? 'selected' : '' }}>
                            {{ $days }} วัน
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="button"
                    onclick="saveApplicationLogRetention()"
                    class="px-4 py-2 text-sm rounded-lg bg-primary-600 text-white hover:bg-primary-700 transition-colors">
                <i class="fas fa-save mr-1"></i>บันทึกการตั้งค่า
            </button>
            <p class="text-sm text-gray-500 sm:ml-auto">
                เก็บไฟล์ที่แก้ไขหลัง <strong>{{ $appLogRetentionCutoff->format('d/m/Y H:i') }}</strong>
                (ปัจจุบัน {{ $appLogRetentionDays }} วัน)
            </p>
        </div>

        <hr class="border-gray-100">

        <div class="flex flex-col lg:flex-row lg:flex-wrap lg:items-center gap-3">
            <p class="text-sm font-medium text-gray-800 w-full lg:w-auto">ล้างด้วยตนเอง</p>
            <button type="button"
                    onclick="clearSelectedApplicationLog()"
                    class="px-4 py-2 text-sm rounded-lg border border-amber-300 text-amber-900 bg-amber-50 hover:bg-amber-100 transition-colors">
                <i class="fas fa-eraser mr-1"></i>ล้างเนื้อหาไฟล์ที่เลือก
            </button>
            <button type="button"
                    onclick="clearAllApplicationLogFiles()"
                    class="px-4 py-2 text-sm rounded-lg border border-red-300 text-red-800 bg-red-50 hover:bg-red-100 transition-colors">
                <i class="fas fa-trash-alt mr-1"></i>ลบไฟล์ log ทั้งหมด
            </button>
            <p class="text-xs text-gray-500 w-full">
                「ล้างเนื้อหา」= ไฟล์ยังอยู่แต่ข้อความหาย · 「ลบทั้งหมด」= ลบทุกไฟล์ .log ในโฟลเดอร์ (แอปจะสร้างใหม่เมื่อมี log ใหม่)
            </p>
        </div>
    </div>
</div>
