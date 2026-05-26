<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class TankOption extends Model
{
    public const TYPE_MATERIAL = 'material';

    public const TYPE_COLOR = 'color';

    protected $table = 'tb_tank_option';

    protected $fillable = [
        'option_type',
        'name',
        'inactive',
        'update_by',
    ];

    protected function casts(): array
    {
        return [
            'inactive' => 'integer',
            'update_by' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('inactive', 0);
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('option_type', $type);
    }
}
