<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThailandProvince extends Model
{
    protected $table = 'tb_thailand_province';

    protected $fillable = [
        'name_th',
        'region_code',
        'aliases',
        'sort_order',
        'inactive',
    ];

    protected $casts = [
        'aliases' => 'array',
        'inactive' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopeActive($query)
    {
        return $query->where('inactive', false);
    }

    /**
     * @return list<string>
     */
    public function aliasList(): array
    {
        $aliases = $this->aliases ?? [];

        return is_array($aliases) ? array_values(array_filter($aliases, fn ($a) => is_string($a) && trim($a) !== '')) : [];
    }
}
