@extends('layouts.app')

@section('title', 'การแจ้งเตือน - TES Group')

@section('content')
<div class="p-6">
    <div class="tes-page-header mb-8 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 mb-2">การแจ้งเตือน</h2>
            <p class="text-gray-600">
                รายการแจ้งเตือนของคุณ
                @if($unreadCount > 0)
                    <span class="inline-flex ml-1 items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-800">{{ $unreadCount }} ยังไม่อ่าน</span>
                @endif
            </p>
            <p class="text-sm text-gray-500 mt-2 flex flex-wrap items-center gap-x-1 gap-y-1">
                <i class="fas fa-clock text-gray-400"></i>
                <span>ระบบเก็บการแจ้งเตือนไว้ <strong class="text-gray-700">{{ $retentionDays }} วัน</strong>
                    (แสดงตั้งแต่ {{ $retentionCutoff->format('d/m/Y') }}) — รายการที่เก่ากว่าจะถูกลบอัตโนมัติ</span>
                @if(auth()->user()->hasWebPermission('settings'))
                    <a href="{{ route('settings.notifications.index', ['tab' => 'overview']) }}"
                       class="text-primary-600 hover:text-primary-800 hover:underline">ปรับระยะเก็บ</a>
                @endif
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @if($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.mark-all-read') }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center px-4 py-2 text-sm font-medium text-primary-700 bg-primary-50 border border-primary-200 rounded-lg hover:bg-primary-100 transition-colors">
                        <i class="fas fa-check-double mr-2"></i>อ่านทั้งหมด
                    </button>
                </form>
            @endif
            @if($totalCount > 0)
                <form method="POST" action="{{ route('notifications.clear-all') }}"
                      onsubmit="return confirm('ลบการแจ้งเตือนทั้งหมด {{ number_format($totalCount) }} รายการ? การดำเนินการนี้ไม่สามารถยกเลิกได้');">
                    @csrf
                    <button type="submit" class="inline-flex items-center px-4 py-2 text-sm font-medium text-red-700 bg-red-50 border border-red-200 rounded-lg hover:bg-red-100 transition-colors">
                        <i class="fas fa-trash-alt mr-2"></i>ล้างทั้งหมด
                    </button>
                </form>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="mb-4 p-4 bg-green-50 border border-green-200 text-green-800 rounded-lg text-sm flex items-center gap-2">
            <i class="fas fa-check-circle text-green-600"></i>
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="mb-4 p-4 bg-amber-50 border border-amber-200 text-amber-900 rounded-lg text-sm flex items-center gap-2">
            <i class="fas fa-exclamation-circle text-amber-600"></i>
            {{ session('error') }}
        </div>
    @endif

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-200 bg-gray-50 flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('notifications.index', ['filter' => 'all']) }}"
                   class="px-3 py-1.5 text-sm font-medium rounded-lg transition-colors {{ $filter !== 'unread' ? 'bg-primary-600 text-white' : 'text-gray-600 hover:bg-gray-100' }}">
                    ทั้งหมด
                </a>
                <a href="{{ route('notifications.index', ['filter' => 'unread']) }}"
                   class="px-3 py-1.5 text-sm font-medium rounded-lg transition-colors {{ $filter === 'unread' ? 'bg-primary-600 text-white' : 'text-gray-600 hover:bg-gray-100' }}">
                    ยังไม่อ่าน
                </a>
            </div>
            @if($totalCount > 0)
                <span class="text-xs text-gray-500">{{ number_format($totalCount) }} รายการ</span>
            @endif
        </div>

        @if($notifications->isEmpty())
            <div class="p-12 text-center text-gray-500">
                <div class="w-16 h-16 rounded-full bg-gray-100 flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-bell-slash text-2xl text-gray-400"></i>
                </div>
                <p class="font-medium text-gray-700">ไม่มีการแจ้งเตือน{{ $filter === 'unread' ? 'ที่ยังไม่อ่าน' : '' }}</p>
                <p class="text-sm text-gray-400 mt-1">เมื่อมีเหตุการณ์ที่เกี่ยวกับคุณ จะแสดงที่นี่</p>
            </div>
        @else
            <ul class="divide-y divide-gray-100">
                @foreach($notifications as $notification)
                    @php $meta = $notification->iconMeta(); @endphp
                    <li class="{{ $notification->is_read ? 'bg-white' : 'bg-blue-50/50' }}">
                        <div class="flex items-stretch gap-0">
                            @if($notification->actionUrl())
                                <a href="{{ route('notifications.open', $notification->id) }}"
                                   class="flex-1 flex items-start gap-3 p-4 hover:bg-gray-50 transition-colors no-underline text-inherit min-w-0">
                            @else
                                <div class="flex-1 flex items-start gap-3 p-4 min-w-0">
                            @endif
                                <div class="w-10 h-10 shrink-0 {{ $meta['bg'] }} rounded-lg flex items-center justify-center">
                                    <i class="fas {{ $meta['icon'] }} {{ $meta['color'] }}"></i>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-start gap-2">
                                        <p class="text-sm font-semibold text-gray-900">{{ $notification->title }}</p>
                                        @if(! $notification->is_read)
                                            <span class="shrink-0 w-2 h-2 mt-1.5 rounded-full bg-blue-500" title="ยังไม่อ่าน"></span>
                                        @endif
                                    </div>
                                    <p class="text-sm text-gray-600 mt-1 leading-relaxed">{{ $notification->message }}</p>
                                    <p class="text-xs text-gray-400 mt-2">{{ $notification->created_at->diffForHumans() }}</p>
                                </div>
                            @if($notification->actionUrl())
                                </a>
                            @else
                                </div>
                            @endif
                            <div class="flex flex-col items-center justify-center gap-1 px-3 border-l border-gray-100">
                                @if(! $notification->is_read && ! $notification->actionUrl())
                                    <form method="POST" action="{{ route('api.notifications.mark-read', $notification->id) }}">
                                        @csrf
                                        <button type="submit" class="text-xs text-primary-600 hover:text-primary-800 px-2 py-1 rounded hover:bg-primary-50" title="ทำเครื่องหมายว่าอ่านแล้ว">
                                            อ่านแล้ว
                                        </button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('api.notifications.destroy', $notification->id) }}" onsubmit="return confirm('ลบการแจ้งเตือนนี้?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-gray-400 hover:text-red-600 p-2 rounded-lg hover:bg-red-50 transition-colors" title="ลบ">
                                        <i class="fas fa-trash-alt text-sm"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
            @if($notifications->hasPages())
                <div class="px-4 py-3 border-t border-gray-200 bg-gray-50">
                    {{ $notifications->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
