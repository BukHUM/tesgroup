@if(session('success'))
    <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
        <i class="fas fa-check-circle mr-1"></i>{{ session('success') }}
    </div>
@endif
