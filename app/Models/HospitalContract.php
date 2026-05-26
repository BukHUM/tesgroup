<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HospitalContract extends Model
{
    protected $table = 'tb_hospital_contract';

    protected $fillable = [
        'contract_no',
        'contract_name',
        'hospital_id',
        'weight',
        'start_weight',
        'note',
        'inactive',
        'start_date',
        'end_date',
        'limit_month_kg',
        'alert_weight',
        'alert_day',
        'alert_at',
        'created_by',
        'updated_by',
        'gen_from_date',
        'gen_to_date',
        'driver_id',
        'car_id',
        'waste_type_id',
        'factory_id',
        'time_in',
        'time_out',
        'arr_chk',
        'completed',
        'warning',
        'qty',
        'tankcar',
    ];

    protected $casts = [
        'weight' => 'decimal:2',
        'start_weight' => 'decimal:2',
        'inactive' => 'integer',
        'start_date' => 'date',
        'end_date' => 'date',
        'limit_month_kg' => 'decimal:2',
        'alert_weight' => 'decimal:2',
        'alert_day' => 'decimal:2',
        'alert_at' => 'date',
        'created_by' => 'integer',
        'updated_by' => 'integer',
        'gen_from_date' => 'date',
        'gen_to_date' => 'date',
        'driver_id' => 'integer',
        'car_id' => 'integer',
        'waste_type_id' => 'integer',
        'factory_id' => 'integer',
        'completed' => 'integer',
        'warning' => 'integer',
        'qty' => 'integer',
    ];

    public function getHosIdAttribute(): ?int
    {
        $id = $this->attributes['hospital_id'] ?? null;

        return $id !== null ? (int) $id : null;
    }

    public function setHosIdAttribute(int|string|null $value): void
    {
        $this->attributes['hospital_id'] = $value;
    }

    public function hospital()
    {
        return $this->belongsTo(Hospital::class, 'hospital_id');
    }

    public function contractWorkers()
    {
        return $this->hasMany(HospitalContractWorker::class, 'contract_id');
    }

    public function contractTanks()
    {
        return $this->hasMany(HospitalContractTank::class, 'contract_id');
    }
}
