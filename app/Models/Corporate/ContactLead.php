<?php

namespace App\Models\Corporate;

use Illuminate\Database\Eloquent\Model;

class ContactLead extends Model
{
    protected $table = 'corporate_contact_leads';

    protected $fillable = [
        'name',
        'organization',
        'email',
        'phone',
        'message',
        'ip',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function markRead(): void
    {
        if ($this->read_at) {
            return;
        }
        $this->forceFill(['read_at' => now()])->save();
    }
}
