<?php

namespace App\Models;

use App\Support\FactoryVisitStatus;
use App\Support\SchemaCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class FactoryVisit extends Model
{
    protected $table = 'tb_factory_visit';

    protected $fillable = [
        'visit_date',
        'factory_id',
        'car_id',
        'driver_id',
        'route_parent_zone_id',
        'status',
        'gross_weight_kg',
        'tare_weight_kg',
        'net_weight_kg',
        'sum_tank_weight_kg',
        'sum_waste_weight_kg',
        'weight_delta_kg',
        'arrived_at',
        'gross_weighed_at',
        'tare_weighed_at',
        'weighed_by',
        'approved_by',
        'approved_at',
        'closed_at',
        'update_by',
        'inactive',
    ];

    protected $casts = [
        'visit_date' => 'date',
        'factory_id' => 'integer',
        'car_id' => 'integer',
        'driver_id' => 'integer',
        'route_parent_zone_id' => 'integer',
        'gross_weight_kg' => 'decimal:2',
        'tare_weight_kg' => 'decimal:2',
        'net_weight_kg' => 'decimal:2',
        'sum_tank_weight_kg' => 'decimal:2',
        'sum_waste_weight_kg' => 'decimal:2',
        'weight_delta_kg' => 'decimal:2',
        'arrived_at' => 'datetime',
        'gross_weighed_at' => 'datetime',
        'tare_weighed_at' => 'datetime',
        'approved_at' => 'datetime',
        'closed_at' => 'datetime',
        'weighed_by' => 'integer',
        'approved_by' => 'integer',
        'update_by' => 'integer',
        'inactive' => 'integer',
    ];

    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class, 'factory_id');
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class, 'car_id');
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function routeParentZone(): BelongsTo
    {
        return $this->belongsTo(ParentZone::class, 'route_parent_zone_id');
    }

    public function visitTransactions(): HasMany
    {
        return $this->hasMany(FactoryVisitTransaction::class, 'factory_visit_id');
    }

    public function transactions(): BelongsToMany
    {
        return $this->belongsToMany(
            Transaction::class,
            'tb_factory_visit_transaction',
            'factory_visit_id',
            'transaction_id'
        )->withPivot(['approval_status', 'approved_by', 'approved_at'])
            ->withTimestamps();
    }

    /** เที่ยวส่งต่อที่เปิดรอบนี้ (null = รอบรับรถของรายการเก็บขนทั่วไป) */
    public function transferShipment(): HasOne
    {
        return $this->hasOne(TransferShipment::class, 'factory_visit_id');
    }

    /** ไม่รวมรอบของเที่ยวส่งต่อ — ใช้กับขั้นตอนรับรถของรายการเก็บขนทั่วไป */
    public function scopeExceptTransfer($query)
    {
        if (! SchemaCache::hasTable('tb_transfer_shipment')) {
            return $query;
        }

        return $query->whereDoesntHave('transferShipment');
    }

    /** เที่ยวส่งต่อที่เปิดรอบนี้ (null = รอบทั่วไป หรือยังไม่มีตารางส่งต่อ) */
    public function linkedTransferShipment(): ?TransferShipment
    {
        if (! SchemaCache::hasTable('tb_transfer_shipment')) {
            return null;
        }

        return $this->transferShipment()->first();
    }

    public function statusLabel(): string
    {
        return FactoryVisitStatus::label((string) $this->status);
    }

    public function isOpen(): bool
    {
        return FactoryVisitStatus::isOpen((string) $this->status);
    }
}
