@props(['ticket'])

@if($ticket->isSystemAutoReporter())
    <div class="flex items-center gap-2 min-w-0">
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-slate-100 border border-slate-200 text-slate-600" title="{{ $ticket->reporterLabel() }}">
            <i class="fas fa-robot text-sm" aria-hidden="true"></i>
        </div>
        <span class="text-sm font-medium text-slate-700 break-words">{{ $ticket->reporterLabel() }}</span>
    </div>
@elseif($ticket->user)
    <div class="flex items-center gap-2 min-w-0">
        <x-user-avatar :user="$ticket->user" :size="40" shape="rounded-lg" />
        <span class="text-sm text-gray-900 break-words">{{ $ticket->reporterLabel() }}</span>
    </div>
@else
    <div class="flex items-center gap-2 min-w-0">
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary-100 border border-gray-200">
            <i class="fas fa-user text-primary-600 text-sm" aria-hidden="true"></i>
        </div>
        <span class="text-sm text-gray-900">-</span>
    </div>
@endif
