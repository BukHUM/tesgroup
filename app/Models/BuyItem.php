<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BuyItem extends Model
{
    protected $table = 'tb_buyitem';
    
    protected $fillable = [
        'buy_date',
        'exp_date',
        'ref_doc_no',
        'sup_id',
        'img1',
        'img2',
        'img3',
        'img4',
        'img5',
        'note',
        'update_by',
        'inactive',
        'group_data',
        'tag_company_name',
    ];

    protected $casts = [
        'buy_date' => 'date',
        'exp_date' => 'date',
        'sup_id' => 'integer',
        'update_by' => 'integer',
        'inactive' => 'integer',
    ];
}
