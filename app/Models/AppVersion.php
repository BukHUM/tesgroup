<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppVersion extends Model
{
    use HasFactory;

    protected $table = 'tb_appversion';

    protected $fillable = [
        'id',
        'version_id',
        'version_name',
        'release_date',
        'description',
        'inactive',
        'created_at',
        'updated_at',
        'update_by',
    ];

    protected $casts = [
        'release_date' => 'date',
        'inactive' => 'boolean',
    ];
}