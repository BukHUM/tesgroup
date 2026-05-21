<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LinePendingLink extends Model
{
    protected $table = 'tb_line_pending_link';

    protected $fillable = [
        'line_user_id',
        'display_name',
        'line_picture_url',
        'last_event_type',
        'first_seen_at',
        'last_seen_at',
    ];

    protected $casts = [
        'first_seen_at' => 'datetime',
        'last_seen_at' => 'datetime',
    ];
}
