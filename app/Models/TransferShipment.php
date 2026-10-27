<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TransferShipmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransferShipment extends Model
{
    protected $table = 'tb_transfer_shipment';

    protected $fillable = [
        'trip_label',
        'shipment_date',
        'disposed_date',
        'transfer_factory_id',
        'destination_factory_id',
        'head_car_id',
        'trailer_car_id',
        'driver_id',
        'route_parent_zone_id',
        'manifest_head_kg',
        'manifest_trailer_kg',
        'manifest_total_kg',
        'non_head_kg',
        'non_trailer_kg',
        'non_total_kg',
        'diff_kg',
        'diff_pct',
        'status',
        'factory_visit_id',
        'departed_at',
        'arrived_at',
        'completed_at',
        'note',
        'created_by',
        'update_by',
        'inactive',
    ];

    protected $casts = [
        'shipment_date' => 'date',
        'disposed_date' => 'date',
        'transfer_factory_id' => 'integer',
        'destination_factory_id' => 'integer',
        'head_car_id' => 'integer',
        'trailer_car_id' => 'integer',
        'driver_id' => 'integer',
        'route_parent_zone_id' => 'integer',
        'manifest_head_kg' => 'decimal:2',
        'manifest_trailer_kg' => 'decimal:2',
        'manifest_total_kg' => 'decimal:2',
        'non_head_kg' => 'decimal:2',
        'non_trailer_kg' => 'decimal:2',
        'non_total_kg' => 'decimal:2',
        'diff_kg' => 'decimal:2',
        'diff_pct' => 'decimal:6',
        'status' => TransferShipmentStatus::class,
        'factory_visit_id' => 'integer',
        'departed_at' => 'datetime',
        'arrived_at' => 'datetime',
        'completed_at' => 'datetime',
        'created_by' => 'integer',
        'update_by' => 'integer',
        'inactive' => 'integer',
    ];

    public function transferFactory(): BelongsTo
    {
        return $this->belongsTo(Factory::class, 'transfer_factory_id');
    }

    public function destinationFactory(): BelongsTo
    {
        return $this->belongsTo(Factory::class, 'destination_factory_id');
    }

    public function headCar(): BelongsTo
    {
        return $this->belongsTo(Car::class, 'head_car_id');
    }

    public function trailerCar(): BelongsTo
    {
        return $this->belongsTo(Car::class, 'trailer_car_id');
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(TransferShipmentItem::class, 'transfer_shipment_id');
    }

    public function loads(): HasMany
    {
        return $this->hasMany(TransferLoad::class, 'transfer_shipment_id');
    }

    public function factoryVisit(): BelongsTo
    {
        return $this->belongsTo(FactoryVisit::class, 'factory_visit_id');
    }

    public function scopeActive($query)
    {
        return $query->where('inactive', 0);
    }

    /**
     * สิ่งที่ยังขาดก่อนกด "ออกจากศูนย์พัก" ตามลำดับที่ตรวจจริง (key => ข้อความเตือนเมื่อขาด)
     * ใช้ทั้งใน TransferHubService::markDeparted และเช็กลิสต์ในหน้ารายละเอียด ให้กฎตรงกันเสมอ
     *
     * @return array<string, string>
     */
    public function departureBlockers(): array
    {
        $blockers = [];
        if (! $this->destination_factory_id) {
            $blockers['destination'] = 'ต้องระบุโรงกำจัดปลายทางก่อนออกเดินทาง';
        }
        if (! $this->head_car_id || ! $this->trailer_car_id) {
            $blockers['cars'] = 'ต้องระบุหัวและพ่วงก่อนออกเดินทาง';
        }
        if (! $this->driver_id) {
            $blockers['driver'] = 'ต้องเลือกคนขับทีมลาก (ทีมงานถัดไป) ก่อนออกเดินทาง';
        }

        return $blockers;
    }
}
