<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransactionDtl extends Model
{
    use HasFactory;

    protected $table = 'tb_transaction_dtl';

    protected $fillable = [
        'id',
        'transaction_id',
        'inactive',
        'seq',
        'waste_type_id',
        'qr_id',
        'tank_weight',
        'waste_weight',
        'tank_waste_weight',
        'qrcode',
        'is_scan',
        'update_by',
        'delete_at',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'inactive' => 'boolean',
        'tank_weight' => 'decimal:2',
        'waste_weight' => 'decimal:2',
        'tank_waste_weight' => 'decimal:2',
        'delete_at' => 'datetime',
    ];

    public function transaction()
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }

    public function wasteType()
    {
        return $this->belongsTo(WasteType::class, 'waste_type_id');
    }

    public function tank()
    {
        return $this->belongsTo(TankQrcode::class, 'qr_id');
    }
}