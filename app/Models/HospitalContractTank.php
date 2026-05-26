<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HospitalContractTank extends Model
{
    protected $table = 'tb_hospital_contract_tank';

    protected $fillable = [
        'contract_id',
        'qr_id',
        'seq',
        'inactive',
    ];

    protected $casts = [
        'contract_id' => 'integer',
        'qr_id' => 'integer',
        'seq' => 'integer',
        'inactive' => 'integer',
    ];

    public function contract()
    {
        return $this->belongsTo(HospitalContract::class, 'contract_id');
    }

    public function tank()
    {
        return $this->belongsTo(TankQrcode::class, 'qr_id');
    }
}
