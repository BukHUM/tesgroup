@extends('layouts.app')

@section('title', 'คำขอ #' . $ticket->id . ' - TES Group')

@section('content')
@php
    $st = $ticket->status;
    $backUrl = $isAdmin ? route('feedback.admin.index', [], false) : route('feedback.mine', [], false);
    $backLabel = $isAdmin ? 'กลับไปจัดการคำขอ' : 'กลับไปคำขอของฉัน';
    $headerBorder = match($st) {
        'pending' => 'border-l-amber-400',
        'in_progress' => 'border-l-blue-500',
        'resolved' => 'border-l-emerald-500',
        'closed' => 'border-l-gray-400',
        default => 'border-l-transparent',
    };
    $remainingAttachments = max(0, 5 - $ticket->attachments->count());
    $lastActivity = $ticket->activities->last();
    $formReturnTo = request('return_to');
    if (! is_string($formReturnTo) || $formReturnTo === '') {
        $formReturnTo = $backUrl;
    }
@endphp
<div class="p-6">
    <div class="tes-page-header mb-8 flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
        <div>
            <a href="{{ $backUrl }}" class="inline-flex items-center text-sm text-gray-600 hover:text-gray-900 mb-3">
                <i class="fas fa-arrow-left mr-2"></i>{{ $backLabel }}
            </a>
            <h2 class="text-2xl font-bold text-gray-900 mb-2">คำขอ #{{ $ticket->id }}</h2>
            <p class="text-lg text-gray-800 mt-1 font-medium break-words [overflow-wrap:anywhere]">{{ $ticket->subject }}</p>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-4 p-4 bg-green-50 border border-green-200 text-green-800 rounded-lg text-sm flex items-center gap-2">
            <i class="fas fa-check-circle text-green-600"></i>
            {{ session('success') }}
        </div>
    @endif
    @if(session('info'))
        <div class="mb-4 p-4 bg-blue-50 border border-blue-200 text-blue-800 rounded-lg text-sm flex items-center gap-2">
            <i class="fas fa-info-circle text-blue-600"></i>
            {{ session('info') }}
        </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <div class="xl:col-span-3 space-y-4">
            <div id="ticket-sidebar-card" class="bg-white rounded-lg shadow-sm border border-gray-200 border-l-4 {{ $headerBorder }} p-5 space-y-4">
                <div data-ticket-status-wrap>
                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-2">สถานะปัจจุบัน</p>
                    @include('feedback.partials.status-badge')
                </div>
                <div class="flex flex-wrap gap-2">
                    @if($ticket->type === 'bug')
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-semibold rounded-md bg-red-100 text-red-800">
                            <i class="fas fa-bug text-[10px]"></i> Bug
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-semibold rounded-md bg-violet-100 text-violet-800">
                            <i class="fas fa-lightbulb text-[10px]"></i> ฟีเจอร์
                        </span>
                    @endif
                    @if($ticket->priority === 'high')
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-semibold rounded-md bg-orange-100 text-orange-800">สูง</span>
                    @elseif($ticket->priority === 'low')
                        <span class="inline-flex px-2 py-0.5 text-xs font-medium rounded-md bg-gray-100 text-gray-600">ต่ำ</span>
                    @else
                        <span class="inline-flex px-2 py-0.5 text-xs font-medium rounded-md bg-gray-100 text-gray-600">ปกติ</span>
                    @endif
                </div>
                <hr class="border-gray-100">
                @if($isAdmin)
                    @include('feedback.partials.assignee-sidebar')
                    <hr class="border-gray-100">
                @endif
                <div>
                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-2">ผู้แจ้ง</p>
                    @include('feedback.partials.reporter-cell', ['ticket' => $ticket])
                </div>
                <div>
                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">เปิดเมื่อ</p>
                    <p class="text-sm text-gray-900">{{ $ticket->created_at->format('d/m/Y H:i') }} น.</p>
                </div>
                <div id="ticket-last-activity-wrap" class="{{ $lastActivity ? '' : 'hidden' }}">
                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">อัปเดตล่าสุด</p>
                    <p id="ticket-last-activity-at" class="text-sm text-gray-900">
                        @if($lastActivity){{ $lastActivity->created_at->format('d/m/Y H:i') }} น.@endif
                    </p>
                </div>
                @if($isAdmin && $mergedTickets->isNotEmpty())
                    <div>
                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-2">เคสที่รวมเข้ามา</p>
                        <ul class="space-y-1 text-sm">
                            @foreach($mergedTickets as $merged)
                                <li>
                                    <span class="text-gray-500 font-mono">#{{ $merged->id }}</span>
                                    <span class="text-gray-700">{{ Str::limit($merged->subject, 40) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @if($isAdmin && !$ticket->isClosed())
                    @include('feedback.partials.merge-into-form', compact('ticket', 'mergeCandidates', 'formReturnTo'))
                @endif
                @if($isAdmin)
                    <div class="pt-2 border-t border-gray-100 space-y-2">
                        @include('feedback.partials.close-ticket-form', [
                            'ticket' => $ticket,
                            'showIcon' => true,
                            'buttonClass' => 'text-sm text-gray-600 hover:text-gray-900',
                        ])
                        @if($canDeleteTickets ?? false)
                            @include('feedback.partials.delete-ticket-form', [
                                'ticket' => $ticket,
                                'canDeleteFeedback' => true,
                                'showIcon' => true,
                                'label' => 'ลบคำขอถาวร',
                                'buttonClass' => 'text-sm text-red-600 hover:text-red-800',
                                'returnTo' => $formReturnTo,
                            ])
                        @endif
                    </div>
                @endif
                @if($ticket->attachments->isNotEmpty())
                    <div>
                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-2">ไฟล์แนบ ({{ $ticket->attachments->count() }})</p>
                        <ul class="space-y-1.5">
                            @foreach($ticket->attachments as $file)
                                <li>
                                    <a href="{{ route('feedback.attachments.download', $file) }}"
                                       class="text-sm text-primary-600 hover:text-primary-900 truncate block"
                                       title="{{ $file->original_name }}">
                                        <i class="fas fa-file mr-1 text-gray-400"></i>{{ $file->original_name }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>

        <div class="xl:col-span-9 min-w-0">
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 min-w-0">
                <div class="px-5 py-3 border-b border-gray-200 bg-gray-50 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-gray-900 flex items-center gap-2">
                        <span class="flex h-7 w-7 items-center justify-center rounded-full bg-amber-100 text-amber-600">
                            <i class="fas fa-history text-xs"></i>
                        </span>
                        ประวัติการสนทนา
                    </h3>
                    <span id="feedback-activity-count" class="text-xs text-gray-500 bg-gray-100 px-2 py-1 rounded-full">{{ $ticket->activities->count() }} รายการ</span>
                </div>

                <div id="feedback-thread" class="p-5 bg-gray-50/50">
                    <div class="feedback-timeline">
                        @forelse($ticket->activities as $activity)
                            @include('feedback.partials.activity', ['activity' => $activity, 'ticket' => $ticket])
                        @empty
                            <p id="feedback-thread-empty" class="text-center text-gray-500 text-sm py-8">ยังไม่มีประวัติ</p>
                        @endforelse
                    </div>
                </div>

                <div id="reply-panel">
                    @if($canReply)
                        @include('feedback.partials.reply-form', compact('ticket', 'isAdmin', 'remainingAttachments', 'assignableUsers'))
                    @else
                        <div class="border-t border-gray-200 bg-gray-50 px-5 py-4 text-sm text-gray-600 text-center">
                            @if($ticket->isClosed())
                                <i class="fas fa-lock mr-1 text-gray-400"></i>
                                คำขอนี้ปิดเคสแล้ว — ไม่สามารถส่งข้อความเพิ่มได้
                            @else
                                ไม่มีสิทธิ์ตอบกลับคำขอนี้
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

@include('feedback.partials.rich-body-styles')
@include('feedback.partials.ticket-timeline-styles')
@include('feedback.partials.ticket-timeline-script')
@endsection
