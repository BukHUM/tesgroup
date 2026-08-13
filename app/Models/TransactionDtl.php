<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransactionDtl extends Model
{
    use HasFactory;

    protected $table = 'tb_transaction_dtl';

    /** decimal(12,2) — น้ำหนักสูงสุดที่คอลัมน์รองรับ (กก.) */
    public const WEIGHT_MAX_KG = 99999999.99;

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

    /** รหัสถังสำหรับแสดงผล — จาก join ถัง */
    public function displayQrcode(): ?string
    {
        if ($this->relationLoaded('tank') && $this->tank) {
            $code = trim((string) ($this->tank->qrcode ?: $this->tank->tank_code));

            return $code !== '' ? $code : null;
        }

        if ((int) ($this->qr_id ?? 0) > 0) {
            $tank = $this->tank()->first(['id', 'qrcode', 'tank_code']);
            if ($tank) {
                $code = trim((string) ($tank->qrcode ?: $tank->tank_code));

                return $code !== '' ? $code : null;
            }
        }

        return null;
    }
}