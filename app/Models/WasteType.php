<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WasteType extends Model
{
    protected $table = 'tb_waste_type';
    
    protected $fillable = [
        'inactive',
        'waste_name',
        'note',
        'update_by',
    ];

    protected $casts = [
        'inactive' => 'integer',
        'update_by' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user who last updated this waste type
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'update_by');
    }

    /**
     * Scope for active waste types
     */
    public function scopeActive($query)
    {
        return $query->where('inactive', 0);
    }

    /**
     * Scope for inactive waste types
     */
    public function scopeInactive($query)
    {
        return $query->where('inactive', 1);
    }

    /**
     * Get status text
     */
    public function getStatusTextAttribute(): string
    {
        return $this->inactive == 0 ? 'ใช้งาน' : 'หยุดใช้งาน';
    }

    /**
     * Get status color class
     */
    public function getStatusColorAttribute(): string
    {
        return $this->inactive == 0 ? 'green' : 'red';
    }

    /**
     * Get icon based on waste type name
     */
    public function getIcon(): string
    {
        $wasteName = strtolower($this->waste_name);
        
        // Medical waste
        if (str_contains($wasteName, 'แพทย์') || str_contains($wasteName, 'medical') || str_contains($wasteName, 'ยา') || str_contains($wasteName, 'เข็ม') || str_contains($wasteName, 'syringe')) {
            return 'fas fa-syringe text-red-600';
        }
        
        // Chemical waste
        if (str_contains($wasteName, 'เคมี') || str_contains($wasteName, 'chemical') || str_contains($wasteName, 'สารเคมี') || str_contains($wasteName, 'พิษ')) {
            return 'fas fa-flask text-orange-600';
        }
        
        // Radioactive waste
        if (str_contains($wasteName, 'กัมมันตภาพ') || str_contains($wasteName, 'radioactive') || str_contains($wasteName, 'รังสี')) {
            return 'fas fa-radiation text-yellow-600';
        }
        
        // Infectious waste
        if (str_contains($wasteName, 'ติดเชื้อ') || str_contains($wasteName, 'infectious') || str_contains($wasteName, 'เชื้อโรค')) {
            return 'fas fa-virus text-red-700';
        }
        
        // Hazardous waste
        if (str_contains($wasteName, 'อันตราย') || str_contains($wasteName, 'hazardous') || str_contains($wasteName, 'biohazard') || str_contains($wasteName, 'ชีวภาพ')) {
            return 'fas fa-biohazard text-red-800';
        }
        
        // Sharp waste
        if (str_contains($wasteName, 'แหลม') || str_contains($wasteName, 'sharp') || str_contains($wasteName, 'มีด') || str_contains($wasteName, 'แก้ว')) {
            return 'fas fa-cut text-gray-600';
        }
        
        // Liquid waste
        if (str_contains($wasteName, 'เหลว') || str_contains($wasteName, 'liquid') || str_contains($wasteName, 'น้ำ')) {
            return 'fas fa-tint text-blue-600';
        }
        
        // Solid waste
        if (str_contains($wasteName, 'แข็ง') || str_contains($wasteName, 'solid') || str_contains($wasteName, 'ของแข็ง')) {
            return 'fas fa-cube text-gray-700';
        }
        
        // General waste
        if (str_contains($wasteName, 'ทั่วไป') || str_contains($wasteName, 'general') || str_contains($wasteName, 'ธรรมดา')) {
            return 'fas fa-trash-alt text-green-600';
        }
        
        // Default icon
        return 'fas fa-trash-alt text-blue-600';
    }

    /**
     * Get icon background class based on waste type
     */
    public function getIconClass(): string
    {
        $wasteName = strtolower($this->waste_name);
        
        // Medical waste
        if (str_contains($wasteName, 'แพทย์') || str_contains($wasteName, 'medical') || str_contains($wasteName, 'ยา') || str_contains($wasteName, 'เข็ม') || str_contains($wasteName, 'syringe')) {
            return 'bg-red-100';
        }
        
        // Chemical waste
        if (str_contains($wasteName, 'เคมี') || str_contains($wasteName, 'chemical') || str_contains($wasteName, 'สารเคมี') || str_contains($wasteName, 'พิษ')) {
            return 'bg-orange-100';
        }
        
        // Radioactive waste
        if (str_contains($wasteName, 'กัมมันตภาพ') || str_contains($wasteName, 'radioactive') || str_contains($wasteName, 'รังสี')) {
            return 'bg-yellow-100';
        }
        
        // Infectious waste
        if (str_contains($wasteName, 'ติดเชื้อ') || str_contains($wasteName, 'infectious') || str_contains($wasteName, 'เชื้อโรค')) {
            return 'bg-red-200';
        }
        
        // Hazardous waste
        if (str_contains($wasteName, 'อันตราย') || str_contains($wasteName, 'hazardous') || str_contains($wasteName, 'biohazard') || str_contains($wasteName, 'ชีวภาพ')) {
            return 'bg-red-300';
        }
        
        // Sharp waste
        if (str_contains($wasteName, 'แหลม') || str_contains($wasteName, 'sharp') || str_contains($wasteName, 'มีด') || str_contains($wasteName, 'แก้ว')) {
            return 'bg-gray-100';
        }
        
        // Liquid waste
        if (str_contains($wasteName, 'เหลว') || str_contains($wasteName, 'liquid') || str_contains($wasteName, 'น้ำ')) {
            return 'bg-blue-100';
        }
        
        // Solid waste
        if (str_contains($wasteName, 'แข็ง') || str_contains($wasteName, 'solid') || str_contains($wasteName, 'ของแข็ง')) {
            return 'bg-gray-200';
        }
        
        // General waste
        if (str_contains($wasteName, 'ทั่วไป') || str_contains($wasteName, 'general') || str_contains($wasteName, 'ธรรมดา')) {
            return 'bg-green-100';
        }
        
        // Default background
        return 'bg-blue-100';
    }
}
