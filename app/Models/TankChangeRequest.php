<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TankChangeRequest extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CANCELLED = 'cancelled';

    protected $table = 'tb_request_change';

    protected $fillable = [
        'inactive',
        'status',
        'user_id',
        'data_id',
        'data_type',
        'data_name',
        'qrcode',
        'note',
        'reject_reason',
        'from_hospital_id',
        'from_snapshot',
        'reviewed_by',
        'reviewed_at',
        'update_by',
    ];

    protected function casts(): array
    {
        return [
            'inactive' => 'integer',
            'user_id' => 'integer',
            'from_hospital_id' => 'integer',
            'from_snapshot' => 'array',
            'reviewed_by' => 'integer',
            'reviewed_at' => 'datetime',
            'update_by' => 'integer',
        ];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function fromHospital(): BelongsTo
    {
        return $this->belongsTo(Hospital::class, 'from_hospital_id');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING && (int) $this->inactive === 0;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_APPROVED => 'อนุมัติแล้ว',
            self::STATUS_REJECTED => 'ปฏิเสธ',
            self::STATUS_CANCELLED => 'ยกเลิก',
            default => 'รออนุมัติ',
        };
    }

    public function destinationTypeLabel(): string
    {
        return match ($this->data_type) {
            'hos' => 'โรงพยาบาล',
            'car' => 'รถเก็บขน',
            'fac' => 'ศูนย์กำจัด',
            'zon' => 'สาย',
            default => (string) $this->data_type,
        };
    }
}
