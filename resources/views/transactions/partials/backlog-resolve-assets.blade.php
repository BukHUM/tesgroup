@once
@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<style>
.flatpickr-input { cursor: pointer; }
.flatpickr-calendar {
    font-family: inherit;
    border-radius: 0.5rem;
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
    z-index: 99999 !important;
}
.flatpickr-day.selected { background: #3b82f6; border-color: #3b82f6; }
.flatpickr-day.today { border-color: #3b82f6; }
.flatpickr-day.today:hover { background: #3b82f6; color: white; }
</style>
@endpush
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
@endpush
@endonce
