<div id="feedback-merge-modal"
     class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/40"
     role="dialog"
     aria-modal="true"
     aria-labelledby="feedback-merge-modal-title">
    <div class="bg-white rounded-xl shadow-xl border border-gray-200 w-full max-w-lg max-h-[90vh] overflow-hidden flex flex-col">
        <div class="px-5 py-4 border-b border-gray-200 flex items-center justify-between">
            <h3 id="feedback-merge-modal-title" class="text-lg font-semibold text-gray-900">รวมเคสที่เลือก</h3>
            <button type="button" class="text-gray-400 hover:text-gray-700 p-1" data-merge-close aria-label="ปิด">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form id="feedback-merge-form" method="post" action="{{ route('feedback.admin.merge') }}" class="flex flex-col min-h-0 flex-1">
            @csrf
            @include('partials.form-return-to', ['fallback' => route('feedback.admin.index', request()->only(['status', 'show_merged']), false)])
            <div class="px-5 py-4 overflow-y-auto flex-1 space-y-4">
                <p class="text-sm text-gray-600">
                    เลือก <strong>เคสหลัก</strong> ที่จะเก็บประวัติการสนทนา — เคสอื่นจะถูกปิดและรวมเข้าเคสหลัก
                </p>
                <div id="feedback-merge-primary-list" class="space-y-2"></div>
                <p id="feedback-merge-empty" class="hidden text-sm text-amber-800 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2">
                    กรุณาเลือกอย่างน้อย 2 เคสจากตาราง
                </p>
            </div>
            <div class="px-5 py-4 border-t border-gray-200 bg-gray-50 flex justify-end gap-2">
                <button type="button" class="px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 rounded-lg" data-merge-close>ยกเลิก</button>
                <button type="submit" id="feedback-merge-submit" class="px-4 py-2 text-sm font-medium text-white bg-primary-600 hover:bg-primary-700 rounded-lg disabled:opacity-50" disabled>
                    <i class="fas fa-compress-arrows-alt mr-1"></i> รวมเคส
                </button>
            </div>
        </form>
    </div>
</div>
