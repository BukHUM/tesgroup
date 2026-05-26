<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class CollectionSatisfactionMedia extends Model
{
    protected $table = 'tb_collection_satisfaction_media';

    protected $fillable = [
        'collection_satisfaction_id',
        'media_type',
        'storage_path',
        'original_name',
        'mime_type',
        'file_size',
        'sort_order',
    ];

    protected $casts = [
        'collection_satisfaction_id' => 'integer',
        'file_size' => 'integer',
        'sort_order' => 'integer',
    ];

    public function satisfaction(): BelongsTo
    {
        return $this->belongsTo(CollectionSatisfaction::class, 'collection_satisfaction_id');
    }

    public function isImage(): bool
    {
        return $this->media_type === 'image';
    }

    public function isVideo(): bool
    {
        return $this->media_type === 'video';
    }

    public function disk(): string
    {
        return (string) config('survey.media.disk', 'local');
    }
}
