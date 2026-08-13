<?php

namespace App\Models;

use App\Support\EquipmentInventoryStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Printer extends Model
{
    use HasFactory;

    protected $table = 'tb_printers';

    protected $fillable = [
        'brand',
        'model',
        'serial_number',
        'printer_type',
        'hospital_id',
        'department',
        'location_detail',
        'print_speed',
        'resolution',
        'paper_size',
        'connectivity',
        'status',
        'qr_code',
        'notes',
        'photo_path',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relationships
    public function hospital()
    {
        return $this->belongsTo(Hospital::class);
    }

    /** สายงานที่ปริ๊นเตอร์นี้รับผิดชอบ (เฉพาะระดับสาย) */
    public function parentZones()
    {
        return $this->belongsToMany(ParentZone::class, 'tb_printer_parent_zone', 'printer_id', 'parent_zone_id')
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
            'hp' => 'HP',
            'canon' => 'Canon',
            'epson' => 'Epson',
            'brother' => 'Brother',
            'samsung' => 'Samsung',
            'xerox' => 'Xerox',
            default => ucfirst($this->brand)
        };
    }

    public function getPrinterTypeTextAttribute()
    {
        return match($this->printer_type) {
            'laser' => 'Laser Printer',
            'inkjet' => 'Inkjet Printer',
            'dot_matrix' => 'Dot Matrix Printer',
            'thermal' => 'Thermal Printer',
            'multifunction' => 'Multifunction Printer',
            default => ucfirst($this->printer_type)
        };
    }

    // Methods
    public function generateQRCode()
    {
        if ($this->qr_code) {
            return $this->qr_code;
        }

        $generator = app(\App\Services\PrinterQrCodeGenerator::class);
        $this->qr_code = $generator->generateNext();
        $this->save();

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
