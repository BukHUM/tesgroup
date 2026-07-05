<?php

namespace App\Models;

use App\Support\TransactionSignatureImage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransactionSign extends Model
{
    use HasFactory;

    protected $table = 'tb_transaction_sign';

    protected $fillable = [
        'id',
        'transaction_id',
        'inactive',
        'seq',
        'sign_name',
        'sign_type',
        'sign_image',
        'latitude',
        'longitude',
        'chk_address',
        'update_by',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'inactive' => 'boolean',
        'seq' => 'integer',
        'update_by' => 'integer',
    ];

    public function transaction()
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'update_by');
    }

    public function imageDataUri(): ?string
    {
        return TransactionSignatureImage::toDataUri($this->sign_image);
    }

    public function signTypeLabel(): ?string
    {
        return match (strtolower((string) ($this->sign_type ?? ''))) {
            'tes' => 'พนักงานเก็บขน',
            'hos' => 'โรงพยาบาล',
            'fac' => 'ศูนย์กำจัด',
            default => null,
        };
    }
}