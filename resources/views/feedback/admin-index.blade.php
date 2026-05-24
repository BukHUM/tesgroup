@extends('layouts.app')

@section('title', 'จัดการคำขอ (แอดมิน) - TES Group')

@section('content')
@php
    $currentStatus = request('status');
    $feedbackListReturnTo = route('feedback.admin.index', request()->only(['status', 'show_merged', 'page']), false);
    $feedbackShowUrl = static function ($ticket) use ($feedbackListReturnTo) {
        return route('feedback.show', $ticket, false).'?return_to='.urlencode($feedbackListReturnTo);
    };
    $totalAll = $statusCounts->sum();
    $statCards = [
        [
            'status' => null,
            'label' => 'ทั้งหมด',
            'count' => $totalAll,
            'icon' => 'fa-inbox',
            'icon_bg' => 'bg-gray-100',
            'icon_color' => 'text-gray-600',
            'active_border' => 'border-primary-500',
            'active_bg' => 'bg-primary-50',
        ],
        [
            'status' => \App\Models\FeedbackTicket::STATUS_PENDING,
            'label' => 'รอดำเนินการ',
            'count' => $statusCounts[\App\Models\FeedbackTicket::STATUS_PENDING] ?? 0,
            'icon' => 'fa-clock',
            'icon_bg' => 'bg-amber-100',
            'icon_color' => 'text-amber-600',
            'active_border' => 'border-amber-500',
            'active_bg' => 'bg-amber-50',
        ],
        [
            'status' => \App\Models\FeedbackTicket::STATUS_IN_PROGRESS,
            'label' => 'กำลังดำเนินการ',
            'count' => $statusCounts[\App\Models\FeedbackTicket::STATUS_IN_PROGRESS] ?? 0,
            'icon' => 'fa-spinner',
            'icon_bg' => 'bg-blue-100',
            'icon_color' => 'text-blue-600',
            'active_border' => 'border-blue-500',
            'active_bg' => 'bg-blue-50',
        ],
        [
            'status' => \App\Models\FeedbackTicket::STATUS_RESOLVED,
            'label' => 'แก้ไขแล้ว',
            'count' => $statusCounts[\App\Models\FeedbackTicket::STATUS_RESOLVED] ?? 0,
            'icon' => 'fa-check-circle',
            'icon_bg' => 'bg-emerald-100',
            'icon_color' => 'text-emerald-600',
            'active_border' => 'border-emerald-500',
            'active_bg' => 'bg-emerald-50',
        ],
        [
            'status' => \App\Models\FeedbackTicket::STATUS_CLOSED,
            'label' => 'ปิดเคส',
            'count' => $statusCounts[\App\Models\FeedbackTicket::STATUS_CLOSED] ?? 0,
            'icon' => 'fa-lock',
            'icon_bg' => 'bg-gray-100',
            'icon_color' => 'text-gray-500',
            'active_border' => 'border-gray-400',
            'active_bg' => 'bg-gray-50',
        ],
    ];
@endphp
<div class="p-6">
    <div class="tes-page-header mb-8">
        <h2 class="text-2xl font-bold text-gray-900 mb-2">จัดการคำขอ</h2>
        <p class="text-gray-600">Bug / ขอฟีเจอร์ จากผู้ใช้ทั้งหมด</p>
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
    @if(session('error'))
        <div class="mb-4 p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg text-sm flex items-center gap-2">
            <i class="fas fa-exclamation-circle text-red-600"></i>
            {{ session('error') }}
        </div>
    @endif
    @if($errors->any())
        <div class="mb-4 p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg text-sm">
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="flex flex-nowrap gap-4 mb-6 overflow-x-auto pb-1">
        @foreach($statCards as $card)
            @php
                $isActive = $card['status'] === null
                    ? ($currentStatus === null || $currentStatus === '')
                    : $currentStatus === $card['status'];
                $href = $card['status'] === null
                    ? route('feedback.admin.index')
                    : route('feedback.admin.index', ['status' => $card['status']]);
            @endphp
            <a href="{{ $href }}"
               class="feedback-stats-card flex-1 min-w-[9.5rem] block tes-card stats-card p-4 no-underline text-inherit focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-1 {{ $isActive ? $card['active_border'].' '.$card['active_bg'] : '' }}">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-gray-600 truncate">{{ $card['label'] }}</p>
                        <p class="text-2xl font-bold text-gray-900">{{ $card['count'] }}</p>
                    </div>
                    <div class="w-10 h-10 shrink-0 {{ $card['icon_bg'] }} rounded-lg flex items-center justify-center">
                        <i class="fas {{ $card['icon'] }} {{ $card['icon_color'] }}"></i>
                    </div>
                </div>
            </a>
        @endforeach
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-200 bg-gray-50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-center gap-2 flex-wrap">
                <h3 class="text-sm font-semibold text-gray-900">รายการคำขอ</h3>
                @if($currentStatus)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-medium rounded-full
                        @if($currentStatus === 'pending') bg-amber-100 text-amber-800
                        @elseif($currentStatus === 'in_progress') bg-blue-100 text-blue-800
                        @elseif($currentStatus === 'resolved') bg-emerald-100 text-emerald-800
                        @else bg-gray-200 text-gray-800 @endif">
                        {{ \App\Models\FeedbackTicket::statusLabel($currentStatus) }}
                    </span>
                    <a href="{{ route('feedback.admin.index') }}" class="text-xs text-gray-500 hover:text-gray-800 inline-flex items-center gap-1">
                        <i class="fas fa-times"></i> ล้างตัวกรอง
                    </a>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        id="feedback-merge-open"
                        disabled
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium rounded-lg border border-violet-200 text-violet-800 bg-violet-50 hover:bg-violet-100 disabled:opacity-40 disabled:cursor-not-allowed">
                    <i class="fas fa-compress-arrows-alt text-xs"></i>
                    รวมเคสที่เลือก
                </button>
                @if($canDeleteTickets ?? false)
                    <form id="feedback-bulk-delete-form" method="POST" action="{{ route('feedback.admin.destroy-bulk') }}" class="hidden">
                        @csrf
                        @include('partials.form-return-to', ['fallback' => $feedbackListReturnTo])
                    </form>
                    <button type="button"
                            id="feedback-bulk-delete-btn"
                            disabled
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium rounded-lg border border-red-200 text-red-800 bg-red-50 hover:bg-red-100 disabled:opacity-40 disabled:cursor-not-allowed">
                        <i class="fas fa-trash-alt text-xs"></i>
                        ลบที่เลือก
                    </button>
                @endif
                <form method="get" class="flex items-center gap-2">
                    @if($currentStatus)
                        <input type="hidden" name="status" value="{{ $currentStatus }}">
                    @endif
                    <label class="inline-flex items-center gap-1.5 text-xs text-gray-600 cursor-pointer">
                        <input type="checkbox" name="show_merged" value="1" class="rounded border-gray-300"
                               {{ request('show_merged') ? 'checked' : '' }}
                               onchange="this.form.submit()">
                        แสดงเคสที่ถูกรวมแล้ว
                    </label>
                    <label for="status-filter" class="text-xs text-gray-500 whitespace-nowrap">กรองสถานะ:</label>
                    <select id="status-filter" name="status" class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm bg-white" onchange="this.form.submit()">
                        <option value="" {{ !$currentStatus ? 'selected' : '' }}>ทุกสถานะ</option>
                        @foreach(\App\Models\FeedbackTicket::statuses() as $key => $label)
                            <option value="{{ $key }}" {{ $currentStatus === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full md:table-fixed divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-3 py-3 w-10" aria-label="เลือกรวมเคส"></th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-14">#</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-[36%] max-w-md">คำขอ</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden md:table-cell whitespace-nowrap">ผู้แจ้ง</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สถานะ</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider hidden sm:table-cell w-24">เกิดซ้ำ</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden lg:table-cell">วันที่</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider w-44"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($tickets as $t)
                        @php
                            $st = $t->status;
                            $rowBorder = match($st) {
                                'pending' => 'border-l-4 border-l-amber-400',
                                'in_progress' => 'border-l-4 border-l-blue-500',
                                'resolved' => 'border-l-4 border-l-emerald-500',
                                'closed' => 'border-l-4 border-l-gray-300',
                                default => 'border-l-4 border-l-transparent',
                            };
                            $rowBg = $st === 'closed' ? 'bg-gray-50/60' : 'bg-white';
                        @endphp
                        <x-list-row :href="$feedbackShowUrl($t)" class="{{ $rowBorder }} {{ $rowBg }} transition-colors">
                            <x-list-row-select
                                class="px-3 text-left align-top"
                                :value="$t->id"
                                checkbox-class="feedback-merge-checkbox"
                                :show="!$t->merged_into_id"
                                :subject="$t->subject"
                                :aria-label="'เลือกคำขอ #' . $t->id"
                            />
                            <td class="px-4 py-4 text-sm font-mono text-gray-500 align-top">
                                #{{ $t->id }}
                                @if($t->merged_into_id)
                                    <div class="text-xs text-violet-700 mt-1 font-sans">
                                        <i class="fas fa-compress-arrows-alt text-[10px]"></i>
                                        รวมเข้า #{{ $t->merged_into_id }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-4 align-top max-w-md w-[36%]">
                                <div class="flex flex-wrap items-center gap-2 mb-1.5">
                                    @if($t->type === 'bug')
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-semibold rounded-md bg-red-100 text-red-800">
                                            <i class="fas fa-bug text-[10px]"></i> Bug
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-semibold rounded-md bg-violet-100 text-violet-800">
                                            <i class="fas fa-lightbulb text-[10px]"></i> ฟีเจอร์
                                        </span>
                                    @endif
                                    @if($t->priority === 'high')
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-semibold rounded-md bg-orange-100 text-orange-800">
                                            <i class="fas fa-exclamation text-[10px]"></i> สูง
                                        </span>
                                    @elseif($t->priority === 'low')
                                        <span class="inline-flex px-2 py-0.5 text-xs font-medium rounded-md bg-gray-100 text-gray-600">ต่ำ</span>
                                    @endif
                                    @if($t->logOccurrenceCount() !== null)
                                        <span class="sm:hidden">
                                            @include('feedback.partials.occurrence-count-cell', ['ticket' => $t])
                                        </span>
                                    @endif
                                </div>
                                <p class="text-sm font-medium leading-snug line-clamp-2 {{ $st === 'closed' ? 'text-gray-600' : 'text-gray-900' }}" title="{{ $t->subject }}">
                                    {{ $t->subject }}
                                </p>
                                <p class="mt-1 text-xs text-gray-500 md:hidden">
                                    {{ $t->reporterLabel() }}
                                </p>
                            </td>
                            <td class="px-4 py-4 text-sm text-gray-900 align-top hidden md:table-cell">
                                @include('feedback.partials.reporter-cell', ['ticket' => $t])
                            </td>
                            <td class="px-4 py-4 align-top whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold rounded-full
                                    @if($st === 'pending') bg-amber-100 text-amber-900 ring-1 ring-amber-200
                                    @elseif($st === 'in_progress') bg-blue-100 text-blue-900 ring-1 ring-blue-200
                                    @elseif($st === 'resolved') bg-emerald-100 text-emerald-900 ring-1 ring-emerald-200
                                    @else bg-gray-200 text-gray-700 ring-1 ring-gray-300 @endif">
                                    @if($st === 'pending')
                                        <i class="fas fa-clock text-[10px]"></i>
                                    @elseif($st === 'in_progress')
                                        <i class="fas fa-spinner text-[10px]"></i>
                                    @elseif($st === 'resolved')
                                        <i class="fas fa-check-circle text-[10px]"></i>
                                    @else
                                        <i class="fas fa-lock text-[10px]"></i>
                                    @endif
                                    {{ \App\Models\FeedbackTicket::statusLabel($st) }}
                                </span>
                            </td>
                            <td class="px-4 py-4 align-top text-center hidden sm:table-cell">
                                @include('feedback.partials.occurrence-count-cell', ['ticket' => $t])
                            </td>
                            <td class="px-4 py-4 text-sm text-gray-500 align-top hidden lg:table-cell whitespace-nowrap">
                                <div>{{ $t->created_at->format('d/m/Y') }}</div>
                                <div class="text-xs text-gray-400">{{ $t->created_at->format('H:i') }} น.</div>
                            </td>
                            <td class="px-4 py-4 text-right text-sm align-top whitespace-nowrap space-x-2 tes-list-row-actions">
                                <a href="{{ $feedbackShowUrl($t) }}" class="text-primary-600 hover:text-primary-900">ดู</a>
                                @if(!$t->isClosed())
                                    <a href="{{ $feedbackShowUrl($t) }}#reply" class="text-success-600 hover:text-success-900">ตอบกลับ</a>
                                @endif
                                @include('feedback.partials.close-ticket-form', ['ticket' => $t, 'showIcon' => true])
                                @if($canDeleteTickets ?? false)
                                    @include('feedback.partials.delete-ticket-form', [
                                        'ticket' => $t,
                                        'canDeleteFeedback' => true,
                                        'showIcon' => true,
                                        'label' => 'ลบ',
                                        'returnTo' => $feedbackListReturnTo,
                                    ])
                                @endif
                            </td>
                        </x-list-row>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-16 text-center">
                                <i class="fas fa-inbox text-4xl text-gray-300 mb-3"></i>
                                <p class="text-gray-500 font-medium">ไม่มีคำขอ{{ $currentStatus ? 'ในสถานะนี้' : '' }}</p>
                                @if($currentStatus)
                                    <a href="{{ route('feedback.admin.index') }}" class="mt-3 inline-block text-sm text-blue-600 hover:text-blue-800">ดูทั้งหมด</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($tickets->hasPages())
            <div class="px-4 py-3 border-t border-gray-200 bg-gray-50">{{ $tickets->links() }}</div>
        @endif
    </div>
</div>

@include('feedback.partials.merge-modal')
@include('feedback.partials.admin-bulk-script')
@endsection
