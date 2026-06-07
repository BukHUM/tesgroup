<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BillingRule extends Model
{
    public const SCOPE_GLOBAL = 'global';

    public const SCOPE_ROUTE = 'route';

    public const SCOPE_HOSPITAL = 'hospital';

    public const SCOPE_CONTRACT = 'contract';

    protected $table = 'tb_billing_rule';

    protected $fillable = [
        'name',
        'scope',
        'hospital_id',
        'route_parent_zone_id',
        'contract_id',
        'rate_type',
        'rate_amount',
        'sort_order',
        'inactive',
        'note',
    ];

    protected $casts = [
        'hospital_id' => 'integer',
        'route_parent_zone_id' => 'integer',
        'contract_id' => 'integer',
        'rate_amount' => 'decimal:2',
        'sort_order' => 'integer',
        'inactive' => 'integer',
    ];

    public function hospital(): BelongsTo
    {
        return $this->belongsTo(Hospital::class, 'hospital_id');
    }

    public function routeParentZone(): BelongsTo
    {
        return $this->belongsTo(ParentZone::class, 'route_parent_zone_id');
    }

    /** @return HasMany<BillingCondition, $this> */
    public function conditions(): HasMany
    {
        return $this->hasMany(BillingCondition::class, 'billing_rule_id')->orderBy('sort_order');
    }

    /** @return HasMany<BillingCondition, $this> */
    public function activeConditions(): HasMany
    {
        return $this->conditions()->where('inactive', 0);
    }

    public function scopeActive($query)
    {
        return $query->where('inactive', 0);
    }

    /**
     * @return array<string, string>
     */
    public static function scopeOptions(): array
    {
        return [
            self::SCOPE_GLOBAL => 'ทั้งระบบ',
            self::SCOPE_ROUTE => 'สายงาน',
            self::SCOPE_HOSPITAL => 'โรงพยาบาล',
            self::SCOPE_CONTRACT => 'สัญญา',
        ];
    }
}
