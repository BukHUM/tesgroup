{{-- Supplier Action Buttons Component --}}
@props(['supplier' => null, 'showEdit' => true, 'showDelete' => true, 'showView' => false])

<div class="flex justify-end space-x-3">
    @if($showView && $supplier)
        <a href="{{ route('suppliers.show', $supplier->id) }}" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
            <i class="fas fa-eye mr-2"></i>
            ดูข้อมูล
        </a>
    @endif
    
    @if($supplier)
        <a href="{{ route('suppliers.show', $supplier->id) }}" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
            ยกเลิก
        </a>
    @else
        <a href="{{ route('suppliers.index') }}" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
            ยกเลิก
        </a>
    @endif
    
    <button type="submit" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors">
        <i class="fas fa-save mr-2"></i>
        {{ $supplier ? 'บันทึกการแก้ไข' : 'บันทึกข้อมูล' }}
    </button>
</div>
