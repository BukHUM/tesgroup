<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PortalPdpaConsent extends Model
{
    protected $table = 'tb_portal_pdpa_consent';

    public const TYPE_LINE = 'line';

    public const TYPE_WEB = 'web';

    protected $fillable = [
        'subject_type',
        'subject_key',
        'policy_version',
        'consented_at',
        'ip_address',
    ];

    protected $casts = [
        'consented_at' => 'datetime',
    ];
}
