<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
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

    public const STATUS_PENDING = 'pending';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_RESOLVED = 'resolved';

    public const STATUS_CLOSED = 'closed';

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

        $users = User::query()->whereIn('id', $ids)->get()->keyBy('id');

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
