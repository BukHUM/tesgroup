<div id="ticket-assignee-wrap">
    <p class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-2">ผู้รับผิดชอบ</p>
    @if($ticket->assignedToUser)
        <div class="flex items-center gap-2">
            <x-user-avatar :user="$ticket->assignedToUser" :size="40" shape="rounded-lg" />
            <span class="text-sm font-medium text-gray-900">{{ $ticket->assignedToUser->name ?? $ticket->assignedToUser->uname }}</span>
        </div>
    @else
        <p class="text-sm text-gray-500">ยังไม่มอบหมาย</p>
    @endif
</div>
