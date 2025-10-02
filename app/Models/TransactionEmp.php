<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransactionEmp extends Model
{
    use HasFactory;

    protected $table = 'tb_transaction_emp';

    protected $fillable = [
        'id',
        'transaction_id',
        'user_id',
        'role',
        'inactive',
        'created_at',
        'updated_at',
        'update_by',
    ];

    protected $casts = [
        'inactive' => 'boolean',
    ];

    public function transaction()
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
