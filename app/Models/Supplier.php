<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Supplier extends Model
{
    protected $table = 'tb_supplier';
    
    protected $fillable = [
        'sup_code',
        'sup_name',
        'inactive',
        'update_by',
    ];

    protected $casts = [
        'inactive' => 'integer',
        'update_by' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user who last updated this supplier
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'update_by');
    }

    /**
     * Scope for active suppliers
     */
    public function scopeActive($query)
    {
        return $query->where('inactive', 0);
    }

    /**
     * Scope for inactive suppliers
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
     * Get icon based on supplier type
     */
    public function getIcon(): string
    {
        $supplierName = strtolower($this->sup_name);
        
        // Medical supplier
        if (str_contains($supplierName, 'แพทย์') || str_contains($supplierName, 'medical') || str_contains($supplierName, 'ยา') || str_contains($supplierName, 'hospital')) {
            return 'fas fa-syringe text-red-600';
        }
        
        // Chemical supplier
        if (str_contains($supplierName, 'เคมี') || str_contains($supplierName, 'chemical') || str_contains($supplierName, 'สารเคมี')) {
            return 'fas fa-flask text-orange-600';
        }
        
        // Equipment supplier
        if (str_contains($supplierName, 'อุปกรณ์') || str_contains($supplierName, 'equipment') || str_contains($supplierName, 'เครื่องมือ')) {
            return 'fas fa-tools text-blue-600';
        }
        
        // Service provider
        if (str_contains($supplierName, 'บริการ') || str_contains($supplierName, 'service') || str_contains($supplierName, 'บริษัท')) {
            return 'fas fa-handshake text-green-600';
        }
        
        // Default icon
        return 'fas fa-handshake text-green-600';
    }

    /**
     * Get icon background class based on supplier type
     */
    public function getIconClass(): string
    {
        $supplierName = strtolower($this->sup_name);
        
        // Medical supplier
        if (str_contains($supplierName, 'แพทย์') || str_contains($supplierName, 'medical') || str_contains($supplierName, 'ยา') || str_contains($supplierName, 'hospital')) {
            return 'bg-red-100';
        }
        
        // Chemical supplier
        if (str_contains($supplierName, 'เคมี') || str_contains($supplierName, 'chemical') || str_contains($supplierName, 'สารเคมี')) {
            return 'bg-orange-100';
        }
        
        // Equipment supplier
        if (str_contains($supplierName, 'อุปกรณ์') || str_contains($supplierName, 'equipment') || str_contains($supplierName, 'เครื่องมือ')) {
            return 'bg-blue-100';
        }
        
        // Service provider
        if (str_contains($supplierName, 'บริการ') || str_contains($supplierName, 'service') || str_contains($supplierName, 'บริษัท')) {
            return 'bg-green-100';
        }
        
        // Default background
        return 'bg-green-100';
    }
}