@extends('layouts.app')

@section('title', 'คำขอ #' . $ticket->id . ' - TES Group')

@section('content')
<div class="p-6 max-w-3xl mx-auto">
    <div class="mb-6 flex items-center justify-between">
        <a href="{{ route('feedback.mine') }}" class="text-sm text-gray-600 hover:text-gray-900">
            <i class="fas fa-arrow-left mr-1"></i>กลับไปคำขอของฉัน
        </a>
        @can('update', $ticket)
            <a href="{{ route('feedback.admin.edit', $ticket) }}" class="text-sm text-purple-600 hover:text-purple-800">แก้ไข (แอดมิน)</a>
        @endcan
    </div>

    @if(session('success'))
        <div class="mb-6 p-4 bg-green-50 border border-green-200 text-green-800 rounded-lg text-sm">
            {{ session('success') }}
        </div>
    @endif

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-sm text-gray-500">คำขอ #{{ $ticket->id }}</p>
                <h2 class="text-xl font-bold text-gray-900 mt-1">{{ $ticket->subject }}</h2>
            </div>
            <div class="flex flex-col items-end gap-1">
                <span class="inline-flex px-3 py-1 text-sm font-medium rounded-full
                    @if($ticket->status === 'pending') bg-amber-100 text-amber-800
                    @elseif($ticket->status === 'in_progress') bg-blue-100 text-blue-800
                    @else bg-gray-100 text-gray-800 @endif">
                    {{ \App\Models\FeedbackTicket::statusLabel($ticket->status) }}
                </span>
                <span class="text-xs text-gray-500">{{ \App\Models\FeedbackTicket::typeLabel($ticket->type) }} · ความสำคัญ: {{ \App\Models\FeedbackTicket::priorityLabel($ticket->priority) }}</span>
            </div>
        </div>

        <div>
            <h3 class="text-sm font-medium text-gray-700 mb-2">รายละเอียด</h3>
            <div class="prose prose-sm max-w-none text-gray-800 whitespace-pre-wrap">{{ $ticket->body }}</div>
        </div>

        @if($ticket->page_url)
            <div>
                <h3 class="text-sm font-medium text-gray-700 mb-1">หน้าที่เกี่ยวข้อง</h3>
                <a href="{{ $ticket->page_url }}" target="_blank" rel="noopener" class="text-blue-600 hover:underline break-all text-sm">{{ $ticket->page_url }}</a>
            </div>
        @endif

        @if($ticket->attachments->isNotEmpty())
            <div>
                <h3 class="text-sm font-medium text-gray-700 mb-2">ไฟล์แนบ</h3>
                <ul class="space-y-3">
                    @foreach($ticket->attachments as $file)
                        <li class="flex flex-col sm:flex-row sm:items-center gap-3 p-3 bg-gray-50 rounded-lg border border-gray-100">
                            @if($file->isImage() && $file->publicUrl())
                                <a href="{{ route('feedback.attachments.download', $file) }}" class="shrink-0">
                                    <img src="{{ $file->publicUrl() }}" alt="" class="h-24 w-auto max-w-[200px] object-contain rounded border border-gray-200 bg-white">
                                </a>
                            @endif
                            <div class="min-w-0 flex-1 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                <div>
                                    <p class="text-sm font-medium text-gray-900 truncate">{{ $file->original_name }}</p>
                                    <p class="text-xs text-gray-500">
                                        @if($file->size_bytes)
                                            {{ number_format($file->size_bytes / 1024, 1) }} KB
                                        @endif
                                    </p>
                                    <a href="{{ route('feedback.attachments.download', $file) }}" class="text-sm text-blue-600 hover:text-blue-800 mt-1 inline-flex items-center">
                                        <i class="fas fa-download mr-1"></i>ดาวน์โหลด
                                    </a>
                                </div>
                                @can('delete', $file)
                                    <form action="{{ route('feedback.attachments.destroy', $file) }}" method="POST" class="shrink-0"
                                          onsubmit="return confirm('ลบไฟล์นี้จากคำขอ?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm text-red-600 hover:text-red-800 inline-flex items-center">
                                            <i class="fas fa-trash-alt mr-1"></i>ลบ
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($ticket->admin_note)
            <div class="border-t border-gray-200 pt-4">
                <h3 class="text-sm font-medium text-gray-700 mb-2">ข้อความจากผู้ดูแล</h3>
                <div class="p-4 bg-blue-50 border border-blue-100 rounded-lg text-sm text-gray-800 whitespace-pre-wrap">{{ $ticket->admin_note }}</div>
            </div>
        @endif

        <div class="text-xs text-gray-400 border-t border-gray-100 pt-4">
            ส่งเมื่อ {{ $ticket->created_at->format('d/m/Y H:i') }}
            @if($ticket->updated_at && $ticket->updated_at->ne($ticket->created_at))
                · อัปเดตล่าสุด {{ $ticket->updated_at->format('d/m/Y H:i') }}
            @endif
        </div>
    </div>
</div>
@endsection
