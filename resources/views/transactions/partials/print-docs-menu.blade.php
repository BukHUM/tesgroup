{{-- PDF links open in the browser by default (stream); use ?download=1 for attachment --}}
<div class="relative">
    <details class="group">
        <summary class="list-none inline-flex cursor-pointer items-center rounded-lg border border-indigo-300 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-800 hover:bg-indigo-100 transition-colors">
            <i class="fas fa-print mr-2"></i>พิมพ์ ตช. / ใบน้ำหนัก
            <i class="fas fa-chevron-down ml-2 text-xs opacity-70"></i>
        </summary>
        <div class="absolute right-0 z-20 mt-1 w-64 rounded-lg border border-gray-200 bg-white py-1 shadow-lg">
            <a href="{{ route('transactions.tor-chor.all', $transaction) }}"
               target="_blank" rel="noopener"
               class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                ตช.
            </a>
            <a href="{{ route('transactions.weight-receipt.pdf', $transaction) }}"
               target="_blank" rel="noopener"
               class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                ใบตรวจรับน้ำหนัก
            </a>
            <a href="{{ route('transactions.thermal-slip', $transaction) }}"
               target="_blank" rel="noopener"
               class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                สลิป Thermal
            </a>
        </div>
    </details>
</div>
