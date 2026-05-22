@if($mergeCandidates->isNotEmpty())
<div class="mt-4 pt-4 border-t border-gray-100">
    <p class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-2">รวมเคสอื่นเข้าเคสนี้</p>
    <form method="post" action="{{ route('feedback.admin.merge') }}" class="space-y-2" onsubmit="return confirm('รวมเคสที่เลือกเข้าเคส #{{ $ticket->id }} และปิดเคสซ้ำ — ยืนยัน?');">
        @csrf
        @include('partials.form-return-to', ['fallback' => $formReturnTo ?? route('feedback.admin.index', [], false)])
        <input type="hidden" name="primary_id" value="{{ $ticket->id }}">
        <select name="ticket_ids[]" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white" required>
            <option value="">— เลือกเคสที่จะรวม —</option>
            @foreach($mergeCandidates as $candidate)
                <option value="{{ $candidate->id }}">
                    #{{ $candidate->id }} — {{ Str::limit($candidate->subject, 60) }}
                    ({{ \App\Models\FeedbackTicket::statusLabel($candidate->status) }})
                </option>
            @endforeach
        </select>
        <button type="submit" class="w-full text-sm px-3 py-2 rounded-lg border border-violet-200 text-violet-800 bg-violet-50 hover:bg-violet-100 font-medium">
            <i class="fas fa-compress-arrows-alt mr-1"></i> รวมเข้าเคสนี้
        </button>
    </form>
</div>
@endif
