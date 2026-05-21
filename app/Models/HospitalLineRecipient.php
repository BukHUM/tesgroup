<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HospitalLineRecipient extends Model
{
    protected $table = 'tb_hospital_line_recipient';

    protected $fillable = [
        'hospital_id',
        'line_user_id',
        'display_name',
        'line_picture_url',
        'role',
        'is_active',
        'linked_at',
        'linked_by',
        'opt_in_at',
    ];

    protected $casts = [
        'hospital_id' => 'integer',
        'is_active' => 'boolean',
        'linked_by' => 'integer',
        'linked_at' => 'datetime',
        'opt_in_at' => 'datetime',
    ];

    public function hospital(): BelongsTo
    {
        return $this->belongsTo(Hospital::class, 'hospital_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
