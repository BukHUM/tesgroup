<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Notification;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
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
        
        $notifications = Notification::forUser($user->id)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();

        return response()->json([
            'notifications' => $notifications,
            'unread_count' => Notification::forUser($user->id)->unread()->count()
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
        $count = Notification::forUser($user->id)->unread()->count();
        
        return response()->json(['count' => $count]);
    }

    /**
     * Mark notification as read.
     */
    public function markAsRead(Request $request, $id)
    {
        $user = Auth::user();
        $notification = Notification::forUser($user->id)->findOrFail($id);
        
        $notification->markAsRead();
        
        return response()->json(['success' => true]);
    }

    /**
     * Mark all notifications as read.
     */
    public function markAllAsRead()
    {
        $user = Auth::user();
        
        Notification::forUser($user->id)
            ->unread()
            ->update([
                'is_read' => true,
                'read_at' => now()
            ]);
        
        return response()->json(['success' => true]);
    }

    /**
     * Delete notification.
     */
    public function destroy($id)
    {
        $user = Auth::user();
        $notification = Notification::forUser($user->id)->findOrFail($id);
        
        $notification->delete();
        
        return response()->json(['success' => true]);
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
