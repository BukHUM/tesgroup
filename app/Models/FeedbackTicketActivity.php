<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeedbackTicketActivity extends Model
{
    protected $table = 'tb_feedback_ticket_activities';

    public const TYPE_CREATED = 'created';

    public const TYPE_COMMENT = 'comment';

    public const TYPE_STATUS_CHANGED = 'status_changed';

    public const TYPE_ATTACHMENT_ADDED = 'attachment_added';

    public const TYPE_ASSIGNED = 'assigned';

    public const TYPE_MERGED = 'merged';

    public const TYPE_LOG_RECURRENCE = 'log_recurrence';

    protected $fillable = [
        'feedback_ticket_id',
        'user_id',
        'type',
        'body',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(FeedbackTicket::class, 'feedback_ticket_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(FeedbackTicketAttachment::class, 'feedback_ticket_activity_id');
    }

    public function isSystemEvent(): bool
    {
        return in_array($this->type, [
            self::TYPE_STATUS_CHANGED,
            self::TYPE_ATTACHMENT_ADDED,
            self::TYPE_ASSIGNED,
            self::TYPE_MERGED,
            self::TYPE_LOG_RECURRENCE,
        ], true);
    }

    public function isFromStaff(?FeedbackTicket $contextTicket = null): bool
    {
        if ($this->isSystemEvent() || ! $this->user_id) {
            return false;
        }

        $ticket = $contextTicket ?? ($this->relationLoaded('ticket') ? $this->ticket : null);
        if (! $ticket) {
            return false;
        }

        return (int) $this->user_id !== (int) $ticket->user_id;
    }

    public static function typeLabel(string $type): string
    {
        return match ($type) {
            self::TYPE_CREATED => 'เปิดคำขอ',
            self::TYPE_COMMENT => 'ข้อความ',
            self::TYPE_STATUS_CHANGED => 'เปลี่ยนสถานะ',
            self::TYPE_ATTACHMENT_ADDED => 'แนบไฟล์',
            self::TYPE_ASSIGNED => 'มอบหมายงาน',
            self::TYPE_MERGED => 'รวมเคส',
            self::TYPE_LOG_RECURRENCE => 'เกิดซ้ำจาก log',
            default => $type,
        };
    }
}
