<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    protected $table = 'tb_notifications';

    protected $fillable = [
        'type',
        'title',
        'message',
        'data',
        'user_id',
        'is_read',
        'read_at'
    ];

    protected $casts = [
        'data' => 'array',
        'is_read' => 'boolean',
        'read_at' => 'datetime'
    ];

    /**
     * Get the user that owns the notification.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Mark notification as read.
     */
    public function markAsRead(): void
    {
        $this->update([
            'is_read' => true,
            'read_at' => now()
        ]);
    }

    /**
     * Mark notification as unread.
     */
    public function markAsUnread(): void
    {
        $this->update([
            'is_read' => false,
            'read_at' => null
        ]);
    }

    /**
     * Scope for unread notifications.
     */
    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    /**
     * Scope for read notifications.
     */
    public function scopeRead($query)
    {
        return $query->where('is_read', true);
    }

    /**
     * Scope for user notifications.
     */
    public function scopeForUser($query, $userId)
    {
        return $query->where(function ($q) use ($userId) {
            $q->where('user_id', $userId)
                ->orWhereNull('user_id');
        });
    }

    /**
     * เฉพาะการแจ้งเตือนที่ส่งถึงผู้ใช้คนนี้โดยตรง
     */
    public function scopeOwnedByUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * เฉพาะรายการที่ยังอยู่ในช่วงเก็บตามการตั้งค่าระบบ
     */
    public function scopeWithinRetention($query, ?Carbon $cutoff = null)
    {
        $cutoff ??= app(\App\Services\InAppNotificationRetentionService::class)->cutoffDate();

        return $query->where('created_at', '>=', $cutoff);
    }

    /**
     * @return array{icon: string, color: string, bg: string}
     */
    public function iconMeta(): array
    {
        return match ($this->type) {
            'transaction_created' => ['icon' => 'fa-plus-circle', 'color' => 'text-green-600', 'bg' => 'bg-green-100'],
            'transaction_checkin' => ['icon' => 'fa-sign-in-alt', 'color' => 'text-blue-600', 'bg' => 'bg-blue-100'],
            'transaction_completed' => ['icon' => 'fa-check-circle', 'color' => 'text-green-600', 'bg' => 'bg-green-100'],
            'transaction_updated' => ['icon' => 'fa-edit', 'color' => 'text-amber-600', 'bg' => 'bg-amber-100'],
            'system_update' => ['icon' => 'fa-sync-alt', 'color' => 'text-purple-600', 'bg' => 'bg-purple-100'],
            'maintenance' => ['icon' => 'fa-tools', 'color' => 'text-orange-600', 'bg' => 'bg-orange-100'],
            'user_created' => ['icon' => 'fa-user-plus', 'color' => 'text-indigo-600', 'bg' => 'bg-indigo-100'],
            'error' => ['icon' => 'fa-exclamation-triangle', 'color' => 'text-red-600', 'bg' => 'bg-red-100'],
            'feedback_ticket_created' => ['icon' => 'fa-inbox', 'color' => 'text-violet-600', 'bg' => 'bg-violet-100'],
            'feedback_ticket_status' => ['icon' => 'fa-flag', 'color' => 'text-amber-600', 'bg' => 'bg-amber-100'],
            'feedback_ticket_reply_staff' => ['icon' => 'fa-headset', 'color' => 'text-blue-600', 'bg' => 'bg-blue-100'],
            'feedback_ticket_reply_reporter' => ['icon' => 'fa-comment-dots', 'color' => 'text-teal-600', 'bg' => 'bg-teal-100'],
            'feedback_ticket_assigned' => ['icon' => 'fa-user-check', 'color' => 'text-indigo-600', 'bg' => 'bg-indigo-100'],
            'mobile_device_registration_request' => ['icon' => 'fa-mobile-screen', 'color' => 'text-cyan-600', 'bg' => 'bg-cyan-100'],
            default => ['icon' => 'fa-bell', 'color' => 'text-blue-600', 'bg' => 'bg-blue-100'],
        };
    }

    public function actionUrl(): ?string
    {
        $data = $this->data ?? [];

        if (! empty($data['feedback_ticket_id'])) {
            return route('feedback.show', (int) $data['feedback_ticket_id']);
        }

        if (! empty($data['device_registration_request_id'])) {
            return route('users.device-registration-requests', [
                'highlight' => (int) $data['device_registration_request_id'],
            ]);
        }

        if (! empty($data['transaction_id'])) {
            return route('transactions.show', (int) $data['transaction_id']);
        }

        $url = $data['url'] ?? null;
        if (! is_string($url) || $url === '' || $url === '/') {
            return null;
        }

        // ใช้ path ในแอปเดียวกัน (กัน APP_URL เก่าชี้โดเมนอื่น)
        $path = parse_url($url, PHP_URL_PATH);
        if (is_string($path) && $path !== '' && $path !== '/') {
            return $path.(parse_url($url, PHP_URL_QUERY) ? '?'.parse_url($url, PHP_URL_QUERY) : '');
        }

        return $url;
    }
}
