<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LineMessageLog extends Model
{
    public $timestamps = false;

    protected $table = 'tb_line_message_log';

    protected $fillable = [
        'hospital_id',
        'transaction_id',
        'message_type',
        'line_user_id',
        'status',
        'line_request_id',
        'error_message',
        'payload_snapshot',
        'sent_at',
    ];

    protected $casts = [
        'hospital_id' => 'integer',
        'transaction_id' => 'integer',
        'payload_snapshot' => 'array',
        'sent_at' => 'datetime',
    ];

    public function hospital(): BelongsTo
    {
        return $this->belongsTo(Hospital::class, 'hospital_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }
}
