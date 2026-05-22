<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Car extends Model
{
    protected $table = 'tb_car';

    protected $primaryKey = 'id';

    protected $fillable = [
        'inactive',
        'car_no',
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
