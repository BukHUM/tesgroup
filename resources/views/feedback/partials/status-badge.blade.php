@php $st = $ticket->status; @endphp
<span id="ticket-status-badge" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold rounded-full
    @if($st === 'pending') bg-amber-100 text-amber-900 ring-1 ring-amber-200
    @elseif($st === 'in_progress') bg-blue-100 text-blue-900 ring-1 ring-blue-200
    @elseif($st === 'resolved') bg-emerald-100 text-emerald-900 ring-1 ring-emerald-200
    @else bg-gray-200 text-gray-700 ring-1 ring-gray-300 @endif">
    @if($st === 'pending')<i class="fas fa-clock text-xs"></i>
    @elseif($st === 'in_progress')<i class="fas fa-spinner text-xs"></i>
    @elseif($st === 'resolved')<i class="fas fa-check-circle text-xs"></i>
    @else<i class="fas fa-lock text-xs"></i>@endif
    {{ \App\Models\FeedbackTicket::statusLabel($st) }}
</span>
