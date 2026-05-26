@php
    $isStaff = $activity->isFromStaff($ticket);
    $isSystem = $activity->isSystemEvent();
    $cardAttachments = $activity->attachments;
    if ($activity->type === \App\Models\FeedbackTicketActivity::TYPE_CREATED && $cardAttachments->isEmpty()) {
        $cardAttachments = $ticket->attachments->whereNull('feedback_ticket_activity_id');
    }
@endphp

@if($activity->type === 'merged')
    @php
        $direction = $activity->meta['direction'] ?? 'into';
    @endphp
    <div class="feedback-timeline-item feedback-timeline-item--system">
        <div class="feedback-timeline-line" aria-hidden="true"></div>
        <div class="feedback-timeline-dot feedback-timeline-dot--violet"></div>
        <div class="feedback-timeline-card feedback-timeline-card--status">
            <p class="text-xs text-gray-500 mb-2">{{ $activity->created_at->format('d/m/Y H:i') }} น.</p>
            <div class="text-sm text-gray-800">
                @if($direction === 'into')
                    <p>
                        <i class="fas fa-compress-arrows-alt text-violet-600 mr-1"></i>
                        รวมเคส
                        <span class="font-mono font-medium text-violet-800">#{{ $activity->meta['from_ticket_id'] ?? '?' }}</span>
                        เข้าเคสนี้
                        @if(!empty($activity->meta['from_subject']))
                            <span class="block text-xs text-gray-600 mt-1">「{{ $activity->meta['from_subject'] }}」</span>
                        @endif
                    </p>
                @else
                    <p>
                        <i class="fas fa-compress-arrows-alt text-violet-600 mr-1"></i>
                        เคสนี้ถูกรวมเข้า
                        <a href="{{ route('feedback.show', $activity->meta['to_ticket_id'] ?? 0) }}" class="font-mono font-medium text-violet-800 hover:underline">
                            #{{ $activity->meta['to_ticket_id'] ?? '?' }}
                        </a>
                    </p>
                @endif
                <p class="text-xs text-gray-500 pt-1">
                    โดย {{ $activity->user?->name ?? $activity->user?->uname ?? 'ระบบ' }}
                </p>
            </div>
        </div>
    </div>
@elseif($activity->type === 'status_changed')
    @php
        $from = $activity->meta['from'] ?? null;
        $to = $activity->meta['to'] ?? null;
    @endphp
    <div class="feedback-timeline-item feedback-timeline-item--system">
        <div class="feedback-timeline-line" aria-hidden="true"></div>
        <div class="feedback-timeline-dot feedback-timeline-dot--amber"></div>
        <div class="feedback-timeline-card feedback-timeline-card--status">
            <p class="text-xs text-gray-500 mb-2">{{ $activity->created_at->format('d/m/Y H:i') }} น.</p>
            <div class="text-sm text-gray-800 space-y-1">
                <p>
                    <span class="text-gray-500">สถานะ:</span>
                    @if($from)
                        <span class="inline-flex px-2 py-0.5 rounded-md bg-gray-100 text-gray-700 text-xs font-medium">{{ \App\Models\FeedbackTicket::statusLabel($from) }}</span>
                        <span class="text-gray-400 mx-1">→</span>
                    @endif
                    <span class="inline-flex px-2 py-0.5 rounded-md bg-amber-50 text-amber-900 border border-amber-100 text-xs font-medium">{{ \App\Models\FeedbackTicket::statusLabel($to ?? '') }}</span>
                </p>
                @if(!empty($activity->meta['auto']))
                    <p class="text-xs text-emerald-800 pt-1 bg-emerald-50 rounded-md px-2 py-1.5 border border-emerald-100">
                        <i class="fas fa-robot mr-1"></i>
                        ระบบปิดเคสอัตโนมัติ — ผู้แจ้งไม่ตอบกลับภายใน {{ (int) ($activity->meta['resolved_hours'] ?? 24) }} ชม. หลังสถานะแก้ไขแล้ว
                    </p>
                @else
                    <p class="text-xs text-gray-500 pt-1">
                        โดย {{ $activity->user?->name ?? $activity->user?->uname ?? 'ระบบ' }}
                    </p>
                @endif
            </div>
        </div>
    </div>
@elseif($activity->type === 'assigned')
    @php
        $fromName = $activity->meta['from_name'] ?? null;
        $toName = $activity->meta['to_name'] ?? null;
    @endphp
    <div class="feedback-timeline-item feedback-timeline-item--system">
        <div class="feedback-timeline-line" aria-hidden="true"></div>
        <div class="feedback-timeline-dot feedback-timeline-dot--blue"></div>
        <div class="feedback-timeline-card feedback-timeline-card--status">
            <p class="text-xs text-gray-500 mb-2">{{ $activity->created_at->format('d/m/Y H:i') }} น.</p>
            <div class="text-sm text-gray-800 space-y-1">
                <p>
                    <span class="text-gray-500">มอบหมาย:</span>
                    @if($fromName)
                        <span class="font-medium">{{ $fromName }}</span>
                        <span class="text-gray-400 mx-1">→</span>
                    @endif
                    @if($toName)
                        <span class="inline-flex px-2 py-0.5 rounded-md bg-blue-50 text-blue-900 border border-blue-100 text-xs font-medium">{{ $toName }}</span>
                    @else
                        <span class="inline-flex px-2 py-0.5 rounded-md bg-gray-100 text-gray-700 text-xs font-medium">ยกเลิกการมอบหมาย</span>
                    @endif
                </p>
                <p class="text-xs text-gray-500 pt-1">
                    โดย {{ $activity->user?->name ?? $activity->user?->uname ?? 'ระบบ' }}
                </p>
            </div>
        </div>
    </div>
@elseif($activity->type === 'log_recurrence')
    <div class="feedback-timeline-item feedback-timeline-item--system">
        <div class="feedback-timeline-line" aria-hidden="true"></div>
        <div class="feedback-timeline-dot feedback-timeline-dot--amber"></div>
        <div class="feedback-timeline-card feedback-timeline-card--status">
            <p class="text-xs text-gray-500 mb-2">{{ $activity->created_at->format('d/m/Y H:i') }} น.</p>
            <div class="text-sm text-gray-800 space-y-1">
                <p class="text-xs font-medium text-orange-800 bg-orange-50 rounded-md px-2 py-1.5 border border-orange-100">
                    <i class="fas fa-redo mr-1"></i>
                    เกิดซ้ำจาก log อัตโนมัติ
                    @if(!empty($activity->meta['occurrence_count']))
                        (ครั้งที่ {{ (int) $activity->meta['occurrence_count'] }})
                    @endif
                </p>
                @if(trim((string) $activity->body) !== '')
                    <div class="feedback-activity-body text-sm text-gray-700 whitespace-pre-wrap leading-relaxed">{{ $activity->body }}</div>
                @endif
            </div>
        </div>
    </div>
@elseif($activity->type === 'created' && (
    $ticket->isAutoFromLog() || !empty($activity->meta['auto_from_log'])
    || $ticket->isAutoFromCustomerSatisfaction() || !empty($activity->meta['auto_from_customer_satisfaction'])
))
    @php
        $isAutoLogCreated = $ticket->isAutoFromLog() || !empty($activity->meta['auto_from_log']);
        $autoCreatedTitle = $isAutoLogCreated
            ? 'เปิดคำขออัตโนมัติจาก log แอปพลิเคชัน'
            : 'เปิดคำขออัตโนมัติจากแบบประเมินลูกค้า';
        $logCopyLines = [
            $autoCreatedTitle.' · '.\App\Models\FeedbackTicket::typeLabel($activity->meta['type'] ?? $ticket->type),
            'เคส #'.$ticket->id.' · '.$activity->created_at->format('d/m/Y H:i').' น.',
        ];
        if (trim((string) $activity->body) !== '') {
            $logCopyLines[] = '';
            $logCopyLines[] = trim((string) $activity->body);
        }
        $logCopyText = implode("\n", $logCopyLines);
        $logCopyTargetId = 'feedback-copy-activity-'.$activity->id;
    @endphp
    {{-- เคสจากระบบ — แสดงฝั่งผู้แจ้ง (robot) เหมือนเคส log อัตโนมัติ --}}
    <div class="feedback-timeline-item feedback-timeline-item--reporter">
        <div class="feedback-timeline-line" aria-hidden="true"></div>
        <div class="feedback-timeline-dot feedback-timeline-dot--teal"></div>
        <div class="feedback-timeline-card feedback-timeline-card--reporter">
            <div class="flex flex-wrap items-start justify-between gap-2 mb-2 pb-2 border-b border-gray-100">
                <div class="flex items-start gap-3 min-w-0">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-slate-100 border border-slate-200 text-slate-600"
                         title="{{ $ticket->reporterLabel() }}">
                        <i class="fas fa-robot text-sm" aria-hidden="true"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-gray-900">{{ $ticket->reporterLabel() }}</p>
                        <span class="inline-flex mt-1 px-2 py-0.5 text-xs font-medium rounded-md bg-teal-50 text-teal-800">ผู้แจ้ง</span>
                    </div>
                </div>
                <div class="flex flex-col items-end gap-1.5 shrink-0">
                    <p class="text-xs text-gray-500 whitespace-nowrap">{{ $activity->created_at->format('d/m/Y H:i') }} น.</p>
                    @include('feedback.partials.copy-text-button', [
                        'text' => $logCopyText,
                        'targetId' => $logCopyTargetId,
                    ])
                </div>
            </div>
            <p class="text-xs font-medium text-gray-500 mb-2">
                <i class="fas fa-flag mr-1"></i>{{ $autoCreatedTitle }}
                · {{ \App\Models\FeedbackTicket::typeLabel($activity->meta['type'] ?? $ticket->type) }}
            </p>
            @if(trim((string) $activity->body) !== '')
                <div class="feedback-activity-body text-sm text-gray-800 whitespace-pre-wrap leading-relaxed max-h-48 overflow-y-auto">{{ \Illuminate\Support\Str::limit($activity->body, 800) }}</div>
            @endif
            @include('feedback.partials.attachment-thumbnails', ['attachments' => $cardAttachments])
        </div>
    </div>
@elseif($activity->type === 'attachment_added' && $cardAttachments->isEmpty())
    <div class="feedback-timeline-item feedback-timeline-item--system">
        <div class="feedback-timeline-line" aria-hidden="true"></div>
        <div class="feedback-timeline-dot feedback-timeline-dot--gray"></div>
        <div class="feedback-timeline-card feedback-timeline-card--status text-sm text-gray-700">
            <p class="text-xs text-gray-500 mb-1">{{ $activity->created_at->format('d/m/Y H:i') }} น.</p>
            <p>
                <strong>{{ $activity->user?->name ?? $activity->user?->uname ?? '-' }}</strong>
                แนบไฟล์ <span class="font-medium">{{ $activity->meta['original_name'] ?? 'ไฟล์' }}</span>
            </p>
        </div>
    </div>
@else
    @php
        $showSystemReporterOnCreated = $activity->type === 'created'
            && $ticket->isSystemAutoReporter()
            && ! $isStaff;
    @endphp
    <div class="feedback-timeline-item {{ $isStaff ? 'feedback-timeline-item--staff' : 'feedback-timeline-item--reporter' }}">
        <div class="feedback-timeline-line" aria-hidden="true"></div>
        <div class="feedback-timeline-dot {{ $isStaff ? 'feedback-timeline-dot--blue' : 'feedback-timeline-dot--teal' }}"></div>
        <div class="feedback-timeline-card {{ $isStaff ? 'feedback-timeline-card--staff' : 'feedback-timeline-card--reporter' }}">
            <div class="flex flex-wrap items-start justify-between gap-2 mb-2 pb-2 border-b border-gray-100">
                <div class="flex items-start gap-3 min-w-0">
                    @if($showSystemReporterOnCreated)
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-slate-100 border border-slate-200 text-slate-600"
                             title="{{ $ticket->reporterLabel() }}">
                            <i class="fas fa-robot text-sm" aria-hidden="true"></i>
                        </div>
                    @elseif($activity->user)
                        <x-user-avatar :user="$activity->user" :size="40" shape="rounded-lg" />
                    @else
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary-100 border border-gray-200">
                            <i class="fas fa-user text-primary-600 text-sm"></i>
                        </div>
                    @endif
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-gray-900">
                            @if($showSystemReporterOnCreated)
                                {{ $ticket->reporterLabel() }}
                            @else
                                {{ $activity->user?->name ?? $activity->user?->uname ?? '-' }}
                            @endif
                        </p>
                        @if($isStaff)
                            <span class="inline-flex mt-1 px-2 py-0.5 text-xs font-medium rounded-md bg-primary-100 text-primary-800">ทีมงาน</span>
                        @else
                            <span class="inline-flex mt-1 px-2 py-0.5 text-xs font-medium rounded-md bg-teal-50 text-teal-800">ผู้แจ้ง</span>
                        @endif
                    </div>
                </div>
                <p class="text-xs text-gray-500 whitespace-nowrap">{{ $activity->created_at->format('d/m/Y H:i') }}</p>
            </div>

            @if($activity->type === 'created')
                <p class="text-xs font-medium text-gray-500 mb-2">
                    <i class="fas fa-flag mr-1"></i>
                    @if($showSystemReporterOnCreated)
                        @if($ticket->isAutoFromLog())
                            เปิดคำขออัตโนมัติจาก log แอปพลิเคชัน
                        @else
                            เปิดคำขออัตโนมัติจากแบบประเมินลูกค้า
                        @endif
                    @else
                        เปิดคำขอ
                    @endif
                    · {{ \App\Models\FeedbackTicket::typeLabel($activity->meta['type'] ?? $ticket->type) }}
                </p>
            @endif

            @if(trim((string) $activity->body) !== '')
                @if($activity->type === 'created' || preg_match('/<[a-z][\s\S]*>/i', $activity->body))
                    <div class="feedback-activity-body feedback-rich-body text-sm text-gray-800 leading-relaxed">{!! \App\Support\FeedbackHtml::display($activity->body) !!}</div>
                @else
                    <div class="feedback-activity-body text-sm text-gray-800 whitespace-pre-wrap leading-relaxed">{{ $activity->body }}</div>
                @endif
            @endif

            @include('feedback.partials.attachment-thumbnails', ['attachments' => $cardAttachments])
        </div>
    </div>
@endif
