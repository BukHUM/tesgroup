<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogFeedbackTicketDedupe extends Model
{
    protected $table = 'tb_log_feedback_ticket_dedupe';

    protected $fillable = [
        'fingerprint',
        'feedback_ticket_id',
        'log_level',
        'log_file',
        'log_summary',
        'normalized_signature',
        'occurrence_count',
        'last_triggered_at',
    ];

    protected function casts(): array
    {
        return [
            'occurrence_count' => 'integer',
            'last_triggered_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(FeedbackTicket::class, 'feedback_ticket_id');
    }
}
