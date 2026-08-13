<?php

namespace App\Models;

use App\Support\EquipmentInventoryStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Inverter extends Model
{
    use HasFactory;

    protected $table = 'tb_inverters';

    protected $fillable = [
        'brand',
        'model',
        'serial_number',
        'inverter_type',
        'power_rating',
        'input_voltage',
        'output_voltage',
        'frequency',
        'efficiency',
        'parent_zone_id',
        'hospital_id',
        'department',
        'location_detail',
        'status',
        'qr_code',
        'notes',
        'photo_path',
    ];

    protected $casts = [
        'power_rating' => 'decimal:2',
        'input_voltage' => 'decimal:1',
        'output_voltage' => 'decimal:1',
        'frequency' => 'decimal:1',
        'efficiency' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relationships
    public function workRoute()
    {
        return $this->belongsTo(ParentZone::class, 'parent_zone_id');
    }

    /** สายงานที่เครื่องแปลงไฟนี้รับผิดชอบ (เฉพาะระดับสาย) */
    public function parentZones()
    {
        return $this->belongsToMany(ParentZone::class, 'tb_inverter_parent_zone', 'inverter_id', 'parent_zone_id')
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

    public function hospital()
    {
        return $this->belongsTo(Hospital::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', EquipmentInventoryStatus::ACTIVE);
    }

    public function scopeMaintenance($query)
    {
        return $query->where('status', EquipmentInventoryStatus::MAINTENANCE);
    }

    public function scopeSpare($query)
    {
        return $query->where('status', EquipmentInventoryStatus::SPARE);
    }

    public function scopeInactive($query)
    {
        return $query->where('status', EquipmentInventoryStatus::INACTIVE);
    }

    public function scopeWithQR($query)
    {
        return $query->whereNotNull('qr_code');
    }

    // Accessors
    public function getStatusTextAttribute()
    {
        return EquipmentInventoryStatus::label($this->status);
    }

    public function getBrandTextAttribute()
    {
        return match($this->brand) {
            'schneider' => 'Schneider Electric',
            'abb' => 'ABB',
            'siemens' => 'Siemens',
            'mitsubishi' => 'Mitsubishi Electric',
            'omron' => 'Omron',
            'delta' => 'Delta Electronics',
            'yaskawa' => 'Yaskawa',
            'fuji' => 'Fuji Electric',
            default => ucfirst($this->brand)
        };
    }

    public function getInverterTypeTextAttribute()
    {
        return match($this->inverter_type) {
            'ac_drive' => 'AC Drive (VFD)',
            'dc_drive' => 'DC Drive',
            'servo_drive' => 'Servo Drive',
            'frequency_converter' => 'Frequency Converter',
            'power_inverter' => 'Power Inverter',
            'ups_inverter' => 'UPS Inverter',
            default => ucfirst($this->inverter_type)
        };
    }

    public function getPowerRatingFormattedAttribute()
    {
        return number_format($this->power_rating, 1) . ' kW';
    }

    public function getEfficiencyFormattedAttribute()
    {
        return number_format($this->efficiency, 1) . '%';
    }

    // Methods
    public function generateQRCode()
    {
        if (! $this->qr_code) {
            $generator = app(\App\Services\InverterQrCodeGenerator::class);
            $this->qr_code = $generator->generateNext();
            $this->save();
        }

        return $this->qr_code;
    }

    public function isActive()
    {
        return $this->status === EquipmentInventoryStatus::ACTIVE;
    }

    public function isMaintenance()
    {
        return $this->status === EquipmentInventoryStatus::MAINTENANCE;
    }

    public function isSpare()
    {
        return $this->status === EquipmentInventoryStatus::SPARE;
    }

    public function isInactive()
    {
        return $this->status === EquipmentInventoryStatus::INACTIVE;
    }
}
