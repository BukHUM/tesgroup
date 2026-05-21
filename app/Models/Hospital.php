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
        'collection_schedule',
        'contract_document_path',
        'contract_document_original_name',
        'contract_start_date',
        'contract_end_date',
        'parent_zone_id',
        'old_hospital_id',
        'contract_id',
        'line_notify_enabled',
        'line_near_distance_km',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'collection_schedule' => 'array',
        'contract_start_date' => 'date',
        'contract_end_date' => 'date',
        'inactive' => 'integer',
        'line_notify_enabled' => 'boolean',
        'line_near_distance_km' => 'float',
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

    public function lineRecipients()
    {
        return $this->hasMany(HospitalLineRecipient::class, 'hospital_id');
    }

    public function activeLineRecipients()
    {
        return $this->lineRecipients()->where('is_active', true);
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
