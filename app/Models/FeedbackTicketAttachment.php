<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class FeedbackTicketAttachment extends Model
{
    protected $table = 'tb_feedback_ticket_attachments';

    protected $fillable = [
        'feedback_ticket_id',
        'feedback_ticket_activity_id',
        'disk',
        'path',
        'original_name',
        'mime_type',
        'size_bytes',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(FeedbackTicket::class, 'feedback_ticket_id');
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(FeedbackTicketActivity::class, 'feedback_ticket_activity_id');
    }

    public function isImage(): bool
    {
        if (! $this->mime_type) {
            return false;
        }

        return str_starts_with($this->mime_type, 'image/');
    }

    public function publicUrl(): ?string
    {
        if ($this->disk !== 'public') {
            return null;
        }

        return Storage::disk($this->disk)->url($this->path);
    }
}
