<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class FeedbackTicket extends Model
{
    protected $table = 'tb_feedback_tickets';

    protected $fillable = [
        'user_id',
        'type',
        'subject',
        'body',
        'status',
        'page_url',
        'priority',
        'admin_note',
        'updated_by',
        'assigned_to',
        'merged_into_id',
    ];

    public const TYPE_BUG = 'bug';

    public const TYPE_FEATURE = 'feature';

    public const TYPE_CUSTOMER_SATISFACTION = 'customer_satisfaction';

    public const STATUS_PENDING = 'pending';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_RESOLVED = 'resolved';

    public const STATUS_CLOSED = 'closed';

    /** ค่าใน admin_note สำหรับเคสที่ cron สร้างจาก log แอป */
    public const ADMIN_NOTE_AUTO_LOG = 'auto:log_feedback';

    /** ค่าใน admin_note สำหรับเคสที่สร้างจากแบบประเมินลูกค้า (คะแนน ≤2) */
    public const ADMIN_NOTE_AUTO_CSAT = 'auto:customer_satisfaction';

    /** ข้อความเปิด body ของเคสที่ LogAutoFeedbackTicketService สร้าง */
    public const BODY_MARKER_AUTO_LOG = 'ระบบสร้างเคสอัตโนมัติจาก log แอปพลิเคชัน';

    /** ข้อความเปิด body ของเคสที่ CustomerSatisfactionFeedbackService สร้าง */
    public const BODY_MARKER_AUTO_CSAT = 'ระบบสร้างเคสอัตโนมัติจากแบบประเมินลูกค้า (ความพึงพอใจการเก็บขน)';

    /**
     * @return array<string, string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_PENDING => 'รอดำเนินการ',
            self::STATUS_IN_PROGRESS => 'กำลังดำเนินการ',
            self::STATUS_RESOLVED => 'แก้ไขแล้ว',
            self::STATUS_CLOSED => 'ปิดเคส',
        ];
    }

    public static function statusKeys(): array
    {
        return array_keys(self::statuses());
    }

    protected static function booted(): void
    {
        static::deleting(function (FeedbackTicket $ticket) {
            foreach ($ticket->attachments as $attachment) {
                if ($attachment->disk && $attachment->path) {
                    Storage::disk($attachment->disk)->delete($attachment->path);
                }
            }
        });
    }

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function updatedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function assignedToUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function mergedInto(): BelongsTo
    {
        return $this->belongsTo(self::class, 'merged_into_id');
    }

    public function mergedTickets(): HasMany
    {
        return $this->hasMany(self::class, 'merged_into_id')->orderByDesc('id');
    }

    public function wasMergedAway(): bool
    {
        return $this->merged_into_id !== null;
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(FeedbackTicketAttachment::class, 'feedback_ticket_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(FeedbackTicketActivity::class, 'feedback_ticket_id')
            ->orderBy('created_at');
    }

    public function logDedupe(): HasOne
    {
        return $this->hasOne(LogFeedbackTicketDedupe::class, 'feedback_ticket_id');
    }

    /**
     * จำนวนครั้งที่ log error ชนิดเดียวกันเกิดขึ้น (เฉพาะเคสจาก log อัตโนมัติ)
     */
    public function logOccurrenceCount(): ?int
    {
        if (! $this->isAutoFromLog()) {
            return null;
        }

        if ($this->relationLoaded('logDedupe') && $this->logDedupe !== null) {
            return max(1, (int) $this->logDedupe->occurrence_count);
        }

        return 1;
    }

    public function logLastTriggeredAt(): ?Carbon
    {
        if ($this->relationLoaded('logDedupe') && $this->logDedupe?->last_triggered_at !== null) {
            return $this->logDedupe->last_triggered_at;
        }

        return null;
    }

    /**
     * โหลด user ที่เกี่ยวข้องครั้งเดียว (ลด duplicate query)
     */
    public function loadDisplayUsers(): void
    {
        if (! $this->relationLoaded('activities')) {
            $this->load('activities');
        }

        $ids = collect([$this->user_id, $this->updated_by, $this->assigned_to])
            ->merge($this->activities->pluck('user_id'))
            ->filter(fn ($id) => $id !== null && $id !== '')
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            $this->setRelation('user', null);
            $this->setRelation('updatedByUser', null);
            $this->setRelation('assignedToUser', null);

            return;
        }

        $users = User::query()->whereIn('id', $ids)->get(User::IDENTITY_COLUMNS)->keyBy('id');

        $this->setRelation('user', $users->get($this->user_id));
        $this->setRelation('updatedByUser', $this->updated_by ? $users->get($this->updated_by) : null);
        $this->setRelation('assignedToUser', $this->assigned_to ? $users->get($this->assigned_to) : null);

        $this->activities->each(function (FeedbackTicketActivity $activity) use ($users) {
            $activity->setRelation('user', $activity->user_id ? $users->get($activity->user_id) : null);
        });
    }

    public function isOwnedBy(User $user): bool
    {
        return (int) $this->user_id === (int) $user->id;
    }

    public function isAutoFromLog(): bool
    {
        $note = trim((string) $this->admin_note);
        if ($note !== '' && str_starts_with($note, self::ADMIN_NOTE_AUTO_LOG)) {
            return true;
        }

        // เคสเก่าที่สร้างก่อนมี admin_note หรือค่าถูกล้าง — ตรวจจากรูปแบบหัวข้อ/body
        if (self::subjectLooksLikeAutoLog((string) $this->subject)) {
            return true;
        }

        return str_contains((string) $this->body, self::BODY_MARKER_AUTO_LOG);
    }

    public static function subjectLooksLikeAutoLog(string $subject): bool
    {
        return (bool) preg_match('/^\[Log\s+[A-Z]+\]\s+/i', trim($subject));
    }

    public function isAutoFromCustomerSatisfaction(): bool
    {
        $note = trim((string) $this->admin_note);
        if ($note !== '' && str_starts_with($note, self::ADMIN_NOTE_AUTO_CSAT)) {
            return true;
        }

        return str_contains((string) $this->body, self::BODY_MARKER_AUTO_CSAT);
    }

    /** เคสที่แสดงผู้แจ้งเป็นระบบ (robot) ไม่ใช่ชื่อ user ที่ผูก user_id */
    public function isSystemAutoReporter(): bool
    {
        return $this->isAutoFromLog() || $this->isAutoFromCustomerSatisfaction();
    }

    public function reporterLabel(): string
    {
        if ($this->isAutoFromLog()) {
            return (string) config('feedback.log_auto_ticket.reporter_label', 'ระบบ (อัตโนมัติจาก log)');
        }

        if ($this->isAutoFromCustomerSatisfaction()) {
            return (string) config(
                'feedback.customer_satisfaction_auto_ticket.reporter_label',
                'ระบบ (อัตโนมัติจากแบบประเมิน)'
            );
        }

        return $this->user?->name ?? $this->user?->uname ?? '-';
    }

    public function isClosed(): bool
    {
        return $this->status === self::STATUS_CLOSED;
    }

    public static function statusLabel(string $status): string
    {
        return self::statuses()[$status] ?? $status;
    }

    public static function typeLabel(string $type): string
    {
        return match ($type) {
            self::TYPE_BUG => 'แจ้ง Bug',
            self::TYPE_FEATURE => 'ขอฟีเจอร์',
            self::TYPE_CUSTOMER_SATISFACTION => 'ความไม่พอใจจากลูกค้า',
            default => $type,
        };
    }

    public static function priorityLabel(string $priority): string
    {
        return match ($priority) {
            'low' => 'ต่ำ',
            'normal' => 'ปกติ',
            'high' => 'สูง',
            default => $priority,
        };
    }
}
