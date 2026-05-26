@props(['type'])

@if($type === \App\Models\FeedbackTicket::TYPE_BUG)
    <span class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-semibold rounded-md bg-red-100 text-red-800">
        <i class="fas fa-bug text-[10px]"></i> Bug
    </span>
@elseif($type === \App\Models\FeedbackTicket::TYPE_CUSTOMER_SATISFACTION)
    <span class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-semibold rounded-md bg-rose-100 text-rose-800">
        <i class="fas fa-star-half-alt text-[10px]"></i> ประเมินลูกค้า
    </span>
@else
    <span class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-semibold rounded-md bg-violet-100 text-violet-800">
        <i class="fas fa-lightbulb text-[10px]"></i> ฟีเจอร์
    </span>
@endif
