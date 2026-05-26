<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HospitalContractWorker extends Model
{
    public const ROLE_DRIVER = 'driver';

    public const ROLE_WORKER = 'worker';

    protected $table = 'tb_hospital_contract_worker';

    protected $fillable = [
        'contract_id',
        'user_id',
        'role',
        'seq',
        'inactive',
    ];

    protected $casts = [
        'contract_id' => 'integer',
        'user_id' => 'integer',
        'seq' => 'integer',
        'inactive' => 'integer',
    ];

    public function contract()
    {
        return $this->belongsTo(HospitalContract::class, 'contract_id');
    }
}
