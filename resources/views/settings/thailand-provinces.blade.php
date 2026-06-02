@extends('layouts.app')

@section('title', 'จังหวัดและภูมิภาค - TES Group')

@section('content')
<div class="p-6 max-w-6xl mx-auto">
    <div class="tes-page-header mb-6 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 mb-1">จังหวัดและภูมิภาค</h2>
            <p class="text-gray-600 text-sm">
                ฐานข้อมูลสำหรับระบุภูมิภาคอัตโนมัติ — เทียบชื่อ/หมายเหตุของโรงพยาบาลกับรายการนี้ (ไม่ใช้ Google/OSM)
            </p>
            <p class="text-xs text-gray-500 mt-1">
                แหล่งข้อมูลปัจจุบัน: <span class="font-medium">{{ $dataSource === 'database' ? 'ฐานข้อมูล' : 'config (รันซิงก์เพื่อย้ายเข้า DB)' }}</span>
                · {{ number_format($totalActive) }} จังหวัด
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('parent-zones.regions.index') }}" class="inline-flex items-center text-sm text-gray-600 hover:text-gray-900">
                <i class="fas fa-arrow-left mr-2"></i>ภูมิภาคและสายงาน
            </a>
            <form method="POST" action="{{ route('parent-zones.provinces.sync') }}" class="inline"
                  onsubmit="return confirm('ซิงก์จาก config/thailand_provinces.php ทับรายการเดิม?');">
                @csrf
                <button type="submit" class="inline-flex items-center px-3 py-2 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">
                    <i class="fas fa-sync-alt mr-2"></i>ซิงก์จาก config
                </button>
            </form>
        </div>
    </div>

    @if(session('success'))
    <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
        <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
    </div>
    @endif

    <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-5 mb-6">
        <h3 class="text-sm font-semibold text-gray-900 mb-3">เพิ่มจังหวัด</h3>
        <form method="POST" action="{{ route('parent-zones.provinces.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
            @csrf
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">ชื่อจังหวัด</label>
                <input type="text" name="name_th" required maxlength="100" placeholder="เช่น ชลบุรี"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">ภูมิภาค</label>
                <select name="region_code" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                    @foreach($regionCodes as $code)
                    <option value="{{ $code }}">{{ $regionLabels[$code] ?? $code }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">ชื่อย่อ (คั่นด้วย comma)</label>
                <input type="text" name="aliases_text" maxlength="500" placeholder="กทม, กรุงเทพ"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div>
                <button type="submit" class="w-full inline-flex justify-center items-center px-4 py-2 rounded-lg bg-primary-600 text-white text-sm font-medium hover:bg-primary-700">
                    <i class="fas fa-plus mr-2"></i>เพิ่ม
                </button>
            </div>
        </form>
    </div>

  @foreach($regionCodes as $regionCode)
    @php $items = $grouped->get($regionCode) ?? collect(); @endphp
    @if($items->isNotEmpty())
    <section class="mb-6">
        <h3 class="text-sm font-semibold text-gray-800 mb-2 px-1">
            {{ $regionLabels[$regionCode] ?? $regionCode }}
            <span class="text-gray-400 font-normal">({{ $items->count() }})</span>
        </h3>
        <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-xs text-gray-500 uppercase">
                    <tr>
                        <th class="px-4 py-2 text-left">จังหวัด</th>
                        <th class="px-4 py-2 text-left">ชื่อย่อ</th>
                        <th class="px-4 py-2 text-right w-28">จัดการ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($items as $province)
                    <tr class="{{ $province->inactive ? 'opacity-50' : '' }}">
                        <td class="px-4 py-2 font-medium text-gray-900">{{ $province->name_th }}</td>
                        <td class="px-4 py-2 text-gray-600 text-xs">{{ implode(', ', $province->aliasList()) ?: '—' }}</td>
                        <td class="px-4 py-2 text-right">
                            <button type="button"
                                    class="text-primary-600 hover:text-primary-800 text-xs font-medium edit-province-btn"
                                    data-id="{{ $province->id }}"
                                    data-name="{{ $province->name_th }}"
                                    data-region="{{ $province->region_code }}"
                                    data-aliases="{{ implode(', ', $province->aliasList()) }}"
                                    data-inactive="{{ $province->inactive ? '1' : '0' }}">
                                แก้ไข
                            </button>
                            <form method="POST" action="{{ route('parent-zones.provinces.destroy', $province) }}" class="inline ml-2"
                                  onsubmit="return confirm('ลบจังหวัด {{ $province->name_th }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 hover:text-red-800 text-xs font-medium">ลบ</button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
    @endif
  @endforeach
</div>

<div id="editProvinceModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">แก้ไขจังหวัด</h3>
        <form id="editProvinceForm" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">ชื่อจังหวัด</label>
                <input type="text" name="name_th" id="editNameTh" required maxlength="100"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">ภูมิภาค</label>
                <select name="region_code" id="editRegionCode" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                    @foreach($regionCodes as $code)
                    <option value="{{ $code }}">{{ $regionLabels[$code] ?? $code }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">ชื่อย่อ (comma)</label>
                <input type="text" name="aliases_text" id="editAliases" maxlength="500"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <label class="inline-flex items-center gap-2 text-sm">
                <input type="checkbox" name="inactive" value="1" id="editInactive" class="rounded border-gray-300">
                <span>ปิดใช้งาน</span>
            </label>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" id="editProvinceCancel" class="px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 rounded-lg">ยกเลิก</button>
                <button type="submit" class="px-4 py-2 text-sm bg-primary-600 text-white rounded-lg hover:bg-primary-700">บันทึก</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const modal = document.getElementById('editProvinceModal');
    const form = document.getElementById('editProvinceForm');
    const baseUrl = @json(url('/parent-zones/provinces'));

    document.querySelectorAll('.edit-province-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const id = btn.dataset.id;
            form.action = baseUrl + '/' + id;
            document.getElementById('editNameTh').value = btn.dataset.name || '';
            document.getElementById('editRegionCode').value = btn.dataset.region || '';
            document.getElementById('editAliases').value = btn.dataset.aliases || '';
            document.getElementById('editInactive').checked = btn.dataset.inactive === '1';
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        });
    });

    document.getElementById('editProvinceCancel')?.addEventListener('click', () => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    });
})();
</script>
@endpush
@endsection
