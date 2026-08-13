<?php

namespace App\Models;

use App\Support\EquipmentInventoryStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Scale extends Model
{
    use HasFactory;

    protected $table = 'tb_scales';

    protected $fillable = [
        'brand',
        'model',
        'serial_number',
        'scale_type',
        'max_capacity',
        'accuracy',
        'display_type',
        'power_source',
        'hospital_id',
        'department',
        'location_detail',
        'status',
        'qr_code',
        'notes',
        'photo_path',
    ];

    protected $casts = [
        'max_capacity' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relationships
    public function hospital()
    {
        return $this->belongsTo(Hospital::class);
    }

    /** สายงานที่เครื่องชั่งนี้รับผิดชอบ (เฉพาะระดับสาย) */
    public function parentZones()
    {
        return $this->belongsToMany(ParentZone::class, 'tb_scale_parent_zone', 'scale_id', 'parent_zone_id')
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
            'tanita' => 'Tanita',
            'omron' => 'Omron',
            'seca' => 'Seca',
            'kern' => 'Kern',
            'avery' => 'Avery',
            'mettler' => 'Mettler Toledo',
            default => ucfirst($this->brand)
        };
    }

    public function getScaleTypeTextAttribute()
    {
        return match($this->scale_type) {
            'digital' => 'เครื่องชั่งดิจิทัล',
            'analog' => 'เครื่องชั่งอนาล็อก',
            'body_weight' => 'เครื่องชั่งน้ำหนักตัว',
            'floor_scale' => 'เครื่องชั่งพื้น',
            'bench_scale' => 'เครื่องชั่งโต๊ะ',
            default => ucfirst($this->scale_type)
        };
    }

    public function getMaxCapacityFormattedAttribute()
    {
        return number_format($this->max_capacity, 0) . ' กก.';
    }

    // Methods
    public function generateQRCode()
    {
        if (! $this->qr_code) {
            $generator = app(\App\Services\ScaleQrCodeGenerator::class);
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
