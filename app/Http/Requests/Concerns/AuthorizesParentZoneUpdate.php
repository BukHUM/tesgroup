<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use App\Models\ParentZone;

trait AuthorizesParentZoneUpdate
{
    public function authorize(): bool
    {
        $zone = $this->route('parent_zone') ?? $this->route('parentZone');

        return $zone instanceof ParentZone
            && ($this->user()?->can('update', $zone) ?? false);
    }
}
