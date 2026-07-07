<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\InAppNotificationRetentionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    /**
     * หน้ารายการแจ้งเตือนทั้งหมดของผู้ใช้ที่ล็อกอิน
     */
    public function showIndex(Request $request)
    {
        $user = $request->user();
        $filter = $request->get('filter', 'all');

        $query = Notification::ownedByUser($user->id)
            ->withinRetention()
            ->orderByDesc('created_at');

        if ($filter === 'unread') {
            $query->unread();
        }

        $notifications = $query->paginate(20)->withQueryString();
        $unreadCount = Notification::ownedByUser($user->id)->withinRetention()->unread()->count();

        $retention = app(InAppNotificationRetentionService::class);
        $retentionDays = $retention->currentDays();
        $retentionCutoff = $retention->cutoffDate();
        // Reuse paginator total when listing all — paginate() already ran the same count query.
        $totalCount = $filter === 'unread'
            ? Notification::ownedByUser($user->id)->withinRetention()->count()
            : $notifications->total();

        return view('notifications.index', compact(
            'notifications',
            'unreadCount',
            'filter',
            'retentionDays',
            'retentionCutoff',
            'totalCount',
        ));
    }

    /**
     * ทำเครื่องหมายว่าอ่านแล้ว แล้วไปยังลิงก์ที่เกี่ยวข้อง (ถ้ามี)
     */
    public function open(Request $request, int $id)
    {
        $notification = Notification::ownedByUser($request->user()->id)->findOrFail($id);
        $notification->markAsRead();

        $url = $notification->actionUrl();

        if (! $url) {
            return redirect()
                ->route('notifications.index')
                ->with('error', 'ไม่พบลิงก์เนื้อหาที่เกี่ยวข้อง');
        }

        return redirect()->to($url);
    }

    /**
     * Get notifications for the authenticated user.
     */
    public function index(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        
        $user = Auth::user();
        $limit = $request->get('limit', 10);
        
        $notifications = Notification::ownedByUser($user->id)
            ->withinRetention()
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();

        return response()->json([
            'notifications' => $notifications,
            'unread_count' => Notification::ownedByUser($user->id)->withinRetention()->unread()->count(),
        ]);
    }

    /**
     * Get unread notifications count.
     */
    public function unreadCount()
    {
        if (!Auth::check()) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        
        $user = Auth::user();
        $count = Notification::ownedByUser($user->id)->withinRetention()->unread()->count();

        return response()->json(['count' => $count]);
    }

    /**
     * Mark notification as read.
     */
    public function markAsRead(Request $request, $id)
    {
        $user = Auth::user();
        $notification = Notification::ownedByUser($user->id)->findOrFail($id);

        $notification->markAsRead();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true]);
        }

        return redirect()
            ->route('notifications.index')
            ->with('success', 'ทำเครื่องหมายว่าอ่านแล้ว');
    }

    /**
     * Mark all notifications as read.
     */
    public function markAllAsRead(Request $request)
    {
        $user = Auth::user();

        Notification::ownedByUser($user->id)
            ->withinRetention()
            ->unread()
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true]);
        }

        return redirect()
            ->route('notifications.index')
            ->with('success', 'อ่านการแจ้งเตือนทั้งหมดแล้ว');
    }

    /**
     * ลบการแจ้งเตือนทั้งหมดของผู้ใช้ที่ล็อกอิน
     */
    public function destroyAll(Request $request)
    {
        $user = $request->user();

        $deleted = Notification::ownedByUser($user->id)->delete();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'deleted' => $deleted,
            ]);
        }

        return redirect()
            ->route('notifications.index')
            ->with('success', 'ลบการแจ้งเตือนทั้งหมดแล้ว ('.number_format($deleted).' รายการ)');
    }

    /**
     * Delete notification.
     */
    public function destroy(Request $request, $id)
    {
        $user = Auth::user();
        $notification = Notification::ownedByUser($user->id)->findOrFail($id);

        $notification->delete();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true]);
        }

        return redirect()
            ->route('notifications.index')
            ->with('success', 'ลบการแจ้งเตือนแล้ว');
    }

    /**
     * Create a new notification.
     */
    public static function createNotification($type, $title, $message, $userId = null, $data = null)
    {
        return Notification::create([
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'user_id' => $userId,
            'data' => $data
        ]);
    }

    /**
     * @param  list<int>  $userIds
     */
    public static function createNotificationsForUsers(
        string $type,
        string $title,
        string $message,
        array $userIds,
        ?array $data = null,
    ): void {
        $userIds = array_values(array_unique(array_filter(
            array_map('intval', $userIds),
            fn (int $id) => $id > 0,
        )));

        if ($userIds === []) {
            return;
        }

        $now = now();
        $encodedData = $data !== null ? json_encode($data, JSON_UNESCAPED_UNICODE) : null;
        $rows = [];

        foreach ($userIds as $userId) {
            $rows[] = [
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'user_id' => $userId,
                'data' => $encodedData,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        Notification::query()->insert($rows);
    }

    /**
     * Create notification for all users.
     */
    public static function createGlobalNotification($type, $title, $message, $data = null)
    {
        return Notification::create([
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'user_id' => null, // null = all users
            'data' => $data
        ]);
    }
}
