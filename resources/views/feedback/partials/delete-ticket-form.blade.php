@if(($canDeleteFeedback ?? auth()->user()?->canDeleteFeedbackTickets()) ?? false)
    @php
        $deleteConfirm = 'ลบคำขอ #'.$ticket->id.' «'.$ticket->subject.'» ถาวร?'."\n\n".'ข้อความ ไฟล์แนบ และประวัติจะถูกลบทั้งหมด';
    @endphp
    <form action="{{ route('feedback.admin.destroy', $ticket) }}" method="POST" class="inline"
          data-no-row-nav
          onsubmit="return confirm(@js($deleteConfirm));">
        @csrf
        @method('DELETE')
        <input type="hidden" name="return_to" value="{{ $returnTo ?? request()->getRequestUri() }}">
        <button type="submit" class="{{ $buttonClass ?? 'text-red-600 hover:text-red-900' }}" title="ลบคำขอถาวร — ข้อมูลจะหายจากระบบ">
            @if(!empty($showIcon))
                <i class="fas fa-trash-alt mr-1" aria-hidden="true"></i>
            @endif
            <span>{{ $label ?? 'ลบ' }}</span>
        </button>
    </form>
@endif
