<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortalContactRequest extends Model
{
    protected $table = 'tb_portal_contact_request';

    public const STATUS_PENDING = 'pending';

    public const STATUS_DONE = 'done';

    protected $fillable = [
        'hospital_id',
        'auth_type',
        'subject_key',
        'contact_name',
        'contact_phone',
        'contact_email',
        'message',
        'status',
        'ip_address',
    ];

    public function hospital(): BelongsTo
    {
        return $this->belongsTo(Hospital::class, 'hospital_id');
    }
}
