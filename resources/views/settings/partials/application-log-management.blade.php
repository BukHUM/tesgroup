<div class="mb-6">
    <x-ui.panel
        key="settings.audit-log.app-log"
        title="การเก็บและล้างไฟล์ Log"
        description="ไฟล์ที่ไม่ได้แก้ไขเกินระยะเวลาที่กำหนดจะถูกลบอัตโนมัติ ทุกวัน 02:15 และเมื่อเปิดแท็บนี้"
    >
        <x-slot:status><span class="badge badge-muted">เก็บ {{ (int) $appLogRetentionDays }} วัน</span></x-slot:status>

        <x-ui.hint>
            <x-slot:why>ไฟล์ log ใน <code class="rounded bg-white px-1 text-xs">storage/logs/*.log</code> ใช้สืบหาสาเหตุเมื่อระบบมีปัญหา ถ้าไม่จำกัดอายุไฟล์จะโตจนกินพื้นที่ดิสก์</x-slot:why>
        </x-ui.hint>

        <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-end gap-4">
            <div class="w-full sm:w-56">
                <label for="appLogRetentionDays" class="block text-sm font-medium text-gray-700 mb-1">เก็บไฟล์ log</label>
                <select id="appLogRetentionDays" class="form-control">
                    @foreach($appLogRetentionOptions as $days)
                        <option value="{{ $days }}" {{ (int) $appLogRetentionDays === (int) $days ? 'selected' : '' }}>
                            {{ $days }} วัน
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="button" onclick="saveApplicationLogRetention()" class="btn btn-primary">
                <i class="fas fa-save"></i>บันทึกการตั้งค่า
            </button>
            <p class="text-sm text-gray-500 sm:ml-auto">
                เก็บไฟล์ที่แก้ไขหลัง <strong>{{ \App\Support\ThaiDate::shortDateTime($appLogRetentionCutoff) }}</strong>
                (ปัจจุบัน {{ $appLogRetentionDays }} วัน)
            </p>
        </div>

        <hr class="border-gray-100">

        <div class="flex flex-col lg:flex-row lg:flex-wrap lg:items-center gap-3">
            <p class="text-sm font-medium text-gray-800 w-full lg:w-auto">ล้างด้วยตนเอง</p>
            <button type="button" onclick="clearSelectedApplicationLog()" class="btn btn-secondary">
                <i class="fas fa-eraser"></i>ล้างเนื้อหาไฟล์ที่เลือก
            </button>
            <button type="button" onclick="clearAllApplicationLogFiles()" class="btn btn-danger">
                <i class="fas fa-trash-alt"></i>ลบไฟล์ log ทั้งหมด
            </button>
            <p class="text-xs text-gray-500 w-full">
                "ล้างเนื้อหา" = ไฟล์ยังอยู่แต่ข้อความหาย · "ลบทั้งหมด" = ลบทุกไฟล์ .log ในโฟลเดอร์ (แอปจะสร้างใหม่เมื่อมี log ใหม่)
            </p>
        </div>
    </x-ui.panel>
</div>
