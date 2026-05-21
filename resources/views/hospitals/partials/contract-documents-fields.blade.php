@php
    use App\Helpers\DateTimeHelper;

    $fc = $fc ?? 'w-full rounded-md border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500';
    $fl = $fl ?? 'mb-2 block text-sm font-medium text-gray-700';
    $flSm = $flSm ?? 'mb-2 block text-xs font-medium text-gray-600';
    $fh = $fh ?? 'mt-2 text-[11px] leading-relaxed text-gray-500';
    $fe = $fe ?? 'mt-1.5 text-sm text-red-600';
    $fg = $fg ?? 'gap-5';
    $fStack = $fStack ?? 'space-y-6';
    $hospital = $hospital ?? null;

    $resolveContractDate = function (string $isoKey, string $displayKey, ?\Illuminate\Support\Carbon $modelDate = null) {
        $iso = old($isoKey);
        if ($iso === null && $modelDate) {
            $iso = $modelDate->format('Y-m-d');
        }
        $display = old($displayKey);
        if ($display === null && $iso) {
            $display = DateTimeHelper::formatDate($iso);
        }

        return ['iso' => $iso ?? '', 'display' => $display ?? ''];
    };

    $contractStart = $resolveContractDate('contract_start_date', 'contract_start_date_display', $hospital?->contract_start_date);
    $contractEnd = $resolveContractDate('contract_end_date', 'contract_end_date_display', $hospital?->contract_end_date);
@endphp

<div class="{{ $fStack }}">
    <div class="grid grid-cols-1 {{ $fg }} xl:grid-cols-3">
        <div class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2 xl:col-span-2">
            <div>
                <label for="contract_start_date_display" class="{{ $fl }}">วันเริ่มสัญญา</label>
                <div class="relative">
                    <input type="text" id="contract_start_date_display" value="{{ $contractStart['display'] }}"
                           autocomplete="off" placeholder="เลือกวันที่"
                           class="{{ $fc }} pr-9 @error('contract_start_date') border-red-500 @enderror">
                    <input type="hidden" id="contract_start_date" name="contract_start_date" value="{{ $contractStart['iso'] }}">
                    <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5 text-gray-400 text-xs">
                        <i class="fas fa-calendar-alt"></i>
                    </span>
                </div>
                @error('contract_start_date')
                    <p class="{{ $fe }}">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="contract_end_date_display" class="{{ $fl }}">วันสิ้นสุดสัญญา</label>
                <div class="relative">
                    <input type="text" id="contract_end_date_display" value="{{ $contractEnd['display'] }}"
                           autocomplete="off" placeholder="เลือกวันที่"
                           class="{{ $fc }} pr-9 @error('contract_end_date') border-red-500 @enderror">
                    <input type="hidden" id="contract_end_date" name="contract_end_date" value="{{ $contractEnd['iso'] }}">
                    <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5 text-gray-400 text-xs">
                        <i class="fas fa-calendar-alt"></i>
                    </span>
                </div>
                @error('contract_end_date')
                    <p class="{{ $fe }}">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="xl:col-span-1">
            <label for="contract_document" class="{{ $fl }}">แนบเอกสารสัญญา</label>
            @if($hospital?->contract_document_path)
                <div class="mb-3 flex flex-wrap items-center gap-2 rounded-md border border-gray-200 bg-white/80 px-3 py-2 text-xs">
                    <a href="{{ route('hospitals.contract-document', $hospital) }}" class="font-medium text-primary-600 hover:underline truncate">
                        <i class="fas fa-file-download mr-1"></i>{{ $hospital->contract_document_original_name ?: 'ดาวน์โหลด' }}
                    </a>
                    <label class="inline-flex cursor-pointer items-center gap-1 text-gray-600">
                        <input type="checkbox" name="remove_contract_document" value="1" class="rounded border-gray-300 text-primary-600" {{ old('remove_contract_document') ? 'checked' : '' }}>
                        <span>ลบไฟล์เดิม</span>
                    </label>
                </div>
            @endif
            <div id="hospital-contract-dropzone"
                 class="relative cursor-pointer rounded-lg border-2 border-dashed border-gray-300 bg-white/80 px-4 py-6 text-center transition-colors hover:border-violet-400 hover:bg-violet-50/40">
                <input type="file" id="contract_document" name="contract_document"
                       accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="sr-only">
                <div class="pointer-events-none">
                    <i class="fas fa-cloud-upload-alt text-lg text-violet-500"></i>
                    <p class="mt-1 text-xs font-medium text-gray-800">คลิกหรือลากไฟล์</p>
                    <p id="hospital-contract-file-hint" class="text-[11px] text-gray-500">PDF, Word, รูป — สูงสุด 10 MB</p>
                </div>
            </div>
            <p id="hospital-contract-selected-name" class="mt-2 hidden text-xs font-medium text-violet-700"></p>
            @error('contract_document')
                <p class="{{ $fe }}">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="border-t border-violet-100/80 pt-6">
        @include('hospitals.partials.collection-schedule-fields', ['hospital' => $hospital, 'fl' => $fl, 'flSm' => $flSm ?? null, 'fh' => $fh ?? null, 'fe' => $fe])
    </div>
</div>
