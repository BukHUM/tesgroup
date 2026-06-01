<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HospitalPortalAccess extends Model
{
    public const AUTH_WEB = 'web';

    public const AUTH_LINE = 'line';

    protected $table = 'tb_hospital_portal_access';

    protected $fillable = [
        'hospital_id',
        'auth_type',
        'line_user_id',
        'user_id',
        'email',
        'password',
        'display_name',
        'is_active',
        'granted_by',
        'granted_at',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'hospital_id' => 'integer',
        'user_id' => 'integer',
        'is_active' => 'boolean',
        'granted_by' => 'integer',
        'granted_at' => 'datetime',
        'last_login_at' => 'datetime',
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
