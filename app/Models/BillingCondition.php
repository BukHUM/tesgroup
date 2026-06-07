<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BillingCondition extends Model
{
    public const REQUIRE_COMPLETED = 'require_completed';

    public const REQUIRE_MIN_QTY = 'require_min_qty';

    public const LOW_CSAT = 'low_csat';

    public const LATE_COLLECTION = 'late_collection';

    public const OFF_SCHEDULE = 'off_schedule';

    public const NO_UNIFORM = 'no_uniform';

    public const NO_COORDINATION = 'no_coordination';

    protected $table = 'tb_billing_condition';

    protected $fillable = [
        'billing_rule_id',
        'condition_type',
        'params',
        'deduction_amount',
        'deduction_percent',
        'sort_order',
        'inactive',
    ];

    protected $casts = [
        'billing_rule_id' => 'integer',
        'params' => 'array',
        'deduction_amount' => 'decimal:2',
        'deduction_percent' => 'decimal:2',
        'sort_order' => 'integer',
        'inactive' => 'integer',
    ];

    public function billingRule(): BelongsTo
    {
        return $this->belongsTo(BillingRule::class, 'billing_rule_id');
    }

    /**
     * @return array<string, string>
     */
    public static function typeOptions(): array
    {
        return [
            self::REQUIRE_COMPLETED => 'นับเฉพาะงานที่เสร็จแล้ว',
            self::REQUIRE_MIN_QTY => 'ขั้นต่ำน้ำหนัก (กก.)',
            self::LOW_CSAT => 'ลูกค้าให้คะแนนต่ำ (CSAT)',
            self::LATE_COLLECTION => 'เข้าเก็บล่าช้า',
            self::OFF_SCHEDULE => 'ไม่เข้าตามแผน',
            self::NO_UNIFORM => 'ไม่ใส่ชุด',
            self::NO_COORDINATION => 'ไม่ประสานงาน',
        ];
    }

    public function typeLabel(): string
    {
        return self::typeOptions()[$this->condition_type] ?? $this->condition_type;
    }
}
