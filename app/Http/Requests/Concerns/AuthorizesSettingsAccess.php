<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

trait AuthorizesSettingsAccess
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->hasAnyWebPermission(['settings']);
    }
}
