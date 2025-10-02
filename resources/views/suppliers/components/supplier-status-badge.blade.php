{{-- Supplier Status Badge Component --}}
@props(['supplier'])

<span class="px-2 py-1 text-xs font-semibold rounded-full {{ $supplier->inactive == 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
    {{ $supplier->status_text }}
</span>
