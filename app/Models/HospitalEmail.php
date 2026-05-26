<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HospitalEmail extends Model
{
    public const LABEL_PRIMARY = 'primary';

    public const LABEL_BACKUP = 'backup';

    protected $table = 'tb_hospital_email';

    protected $fillable = [
        'hospital_id',
        'email',
        'label',
        'is_primary',
        'inactive',
    ];

    protected $casts = [
        'hospital_id' => 'integer',
        'is_primary' => 'integer',
        'inactive' => 'integer',
    ];

    public function hospital(): BelongsTo
    {
        return $this->belongsTo(Hospital::class, 'hospital_id');
    }
}
