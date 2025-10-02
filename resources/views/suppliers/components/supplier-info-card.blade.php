{{-- Supplier Info Card Component --}}
@props(['supplier', 'title' => 'ข้อมูลตัวแทนจำหน่าย', 'icon' => 'fas fa-handshake', 'iconClass' => 'bg-green-100'])

<div class="bg-white rounded-lg shadow-sm border border-gray-200">
    <div class="p-6 border-b border-gray-200">
        <h3 class="text-lg font-semibold text-gray-900 flex items-center">
            <div class="w-10 h-10 {{ $iconClass }} rounded-lg flex items-center justify-center mr-3">
                <i class="{{ $icon }} text-lg"></i>
            </div>
            {{ $title }}
        </h3>
    </div>
    <div class="p-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Supplier Code -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-3">
                    <i class="fas fa-code mr-2 text-blue-600"></i>
                    รหัสตัวแทนจำหน่าย
                </label>
                <div class="p-3 bg-gray-50 rounded-lg border border-gray-200">
                    <span class="text-sm text-gray-900">{{ $supplier->sup_code ?? '-' }}</span>
                </div>
            </div>

            <!-- Supplier Name -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-3">
                    <i class="fas fa-handshake mr-2 text-blue-600"></i>
                    ชื่อตัวแทนจำหน่าย
                </label>
                <div class="p-3 bg-gray-50 rounded-lg border border-gray-200">
                    <span class="text-sm text-gray-900">{{ $supplier->sup_name }}</span>
                </div>
            </div>

            <!-- Status -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-3">
                    <i class="fas fa-toggle-on mr-2 text-blue-600"></i>
                    สถานะ
                </label>
                <div class="p-3 bg-gray-50 rounded-lg border border-gray-200">
                    @include('suppliers.components.supplier-status-badge', ['supplier' => $supplier])
                </div>
            </div>

            <!-- ID -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-3">
                    <i class="fas fa-hashtag mr-2 text-blue-600"></i>
                    รหัสระบบ
                </label>
                <div class="p-3 bg-gray-50 rounded-lg border border-gray-200">
                    <span class="text-sm text-gray-900">{{ $supplier->id }}</span>
                </div>
            </div>
        </div>
    </div>
</div>
