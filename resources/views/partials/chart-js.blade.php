{{-- Load Chart.js only on pages that render charts (not global layout). --}}
@once
    @push('scripts')
        @vite(['resources/js/pages/chart.js'])
    @endpush
@endonce
