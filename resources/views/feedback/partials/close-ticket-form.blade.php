@can('close', $ticket)
    @php
        $closeConfirm = 'ปิดเคส #'.$ticket->id.' «'.$ticket->subject.'»?'."\n\n".'สถานะจะเปลี่ยนเป็น「ปิดเคส」 — ข้อมูลยังอยู่ในระบบ ไม่ได้ลบออก';
    @endphp
    <form action="{{ route('feedback.admin.close', $ticket) }}" method="POST" class="inline"
          data-no-row-nav
          onsubmit="return confirm(@js($closeConfirm));">
        @csrf
        <button type="submit" class="{{ $buttonClass ?? 'text-gray-600 hover:text-gray-900' }}" title="ปิดเคส — เปลี่ยนสถานะเท่านั้น">
            @if(!empty($showIcon))
                <i class="fas fa-lock mr-1"></i>
            @endif
            {{ $label ?? 'ปิดเคส' }}
        </button>
    </form>
@endcan
