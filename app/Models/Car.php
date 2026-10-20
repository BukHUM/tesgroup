<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Car extends Model
{
    /** รถ placeholder สำหรับรายการที่ไม่ระบุทะเบียน (รองรับ FK หลัง Phase 1) */
    public const SENTINEL_CAR_NO = 'N/A-SYSTEM';

    protected $table = 'tb_car';

    protected $primaryKey = 'id';

    protected $fillable = [
        'inactive',
        'car_no',
        'vehicle_kind',
        'brand',
        'model',
        'note',
        'qrcode',
        'buy_id',
        'mile_number',
        'gen_lot',
        'update_by',
        'seq',
        'car_approve_id',
        'car_approve_act',
    ];

    protected $casts = [
        'inactive' => 'integer',
        'vehicle_kind' => 'string',
        'buy_id' => 'integer',
        'mile_number' => 'integer',
        'update_by' => 'integer',
        'seq' => 'integer',
        'car_approve_act' => 'integer',
    ];

    // Performance optimizations
    protected $hidden = [
        'buy_id', 'update_by', 'seq', 'car_approve_id', 'car_approve_act',
    ];

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('inactive', 0);
    }

    public function scopeInactive($query)
    {
        return $query->where('inactive', 1);
    }

    public function scopeMaintenance($query)
    {
        return $query->where('inactive', 2);
    }

    public function scopeExcludingSentinel($query)
    {
        return $query->where('car_no', '!=', self::SENTINEL_CAR_NO);
    }

    public function isSentinel(): bool
    {
        return $this->car_no === self::SENTINEL_CAR_NO;
    }

    /**
     * คืน car_id ที่บันทึกได้ตาม FK — ถ้าไม่เลือกรถใช้ sentinel
     */
    public static function resolveTransactionCarId(mixed $carId): int
    {
        $id = (int) ($carId ?? 0);

        return $id > 0 ? $id : static::sentinelIdOrCreate();
    }

    public static function sentinelIdOrCreate(): int
    {
        static $cachedId = null;

        if ($cachedId !== null) {
            return $cachedId;
        }

        $existing = static::query()
            ->where('car_no', self::SENTINEL_CAR_NO)
            ->value('id');

        if ($existing) {
            return $cachedId = (int) $existing;
        }

        $cachedId = (int) static::query()->create([
            'inactive' => 1,
            'car_no' => self::SENTINEL_CAR_NO,
            'note' => 'รถ placeholder สำหรับรายการที่ไม่ระบุทะเบียน',
            'car_approve_act' => 0,
        ])->id;

        return $cachedId;
    }

    // Relationships
    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'car_id');
    }

    public function lastCheckoutTransaction()
    {
        return $this->hasOne(Transaction::class, 'car_id')
            ->whereNotNull('time_out')
            ->whereNotNull('factory_id')
            ->orderBy('time_out', 'desc');
    }

    public function lastCheckoutFactory()
    {
        return $this->hasOneThrough(
            Factory::class,
            Transaction::class,
            'car_id', // Foreign key on transactions table
            'id', // Foreign key on factories table
            'id', // Local key on cars table
            'factory_id' // Local key on transactions table
        )->whereNotNull('tb_transaction.time_out')
            ->orderBy('tb_transaction.time_out', 'desc');
    }

    /** สายงานที่รถคันนี้รับผิดชอบ (เฉพาะระดับสาย — parent_id ไม่เป็น null) */
    public function parentZones()
    {
        return $this->belongsToMany(ParentZone::class, 'tb_car_parent_zone', 'car_id', 'parent_zone_id')
            ->withTimestamps();
    }

    /**
     * @return list<int>
     */
    public function workRouteIds(): array
    {
        $this->loadMissing('parentZones');

        return $this->parentZones->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
    }
}
