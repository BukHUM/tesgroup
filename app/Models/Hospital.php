<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Hospital extends Model
{
    protected $table = 'tb_hospital';

    protected $fillable = [
        'inactive',
        'hospital_name',
        'tel',
        'time_in',
        'time_out',
        'latitude',
        'longitude',
        'email011',
        'email012',
        'email02',
        'email03',
        'email04',
        'email05',
        'zone_id',
        'hospital_code',
        'hospital_type',
        'payment_type1',
        'payment_type2',
        'payment_type3',
        'note',
        'collection_schedule_note',
        'contract_document_path',
        'contract_document_original_name',
        'parent_zone_id',
        'old_hospital_id',
        'contract_id',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'inactive' => 'integer',
        'parent_zone_id' => 'integer',
        'contract_id' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    // Relationships
    public function parentZone()
    {
        return $this->belongsTo(ParentZone::class, 'parent_zone_id');
    }

    public function contracts()
    {
        return $this->hasMany(HospitalContract::class, 'hos_id');
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'hospital_id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('inactive', 0);
    }

    // Accessors
    public function getNameAttribute()
    {
        return $this->hospital_name;
    }
}
