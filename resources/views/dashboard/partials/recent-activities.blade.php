<div class="dashboard-panel bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
    <div class="p-6 border-b border-gray-200">
        <h3 class="text-lg font-semibold text-gray-900">กิจกรรมล่าสุด</h3>
    </div>
    <div class="p-6">
        <div class="space-y-4">
            @forelse($recent_activities ?? [] as $activity)
                <div class="flex items-start space-x-3">
                    <div class="w-8 h-8 bg-{{ $activity['color'] }}-100 rounded-full flex items-center justify-center shrink-0">
                        <i class="fas fa-{{ $activity['icon'] }} text-{{ $activity['color'] }}-600 text-sm"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm text-gray-900">{{ $activity['description'] }}</p>
                        <p class="text-xs text-gray-500">{{ $activity['details'] }}</p>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-500">ไม่มีกิจกรรมล่าสุด</p>
            @endforelse
        </div>
    </div>
</div>
