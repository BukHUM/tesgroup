<?php

declare(strict_types=1);

namespace App\Policies;

use App\Policies\Concerns\ChecksWebPermission;

final class HospitalTypePolicy
{
    use ChecksWebPermission;

    protected function permissionKeys(): string|array
    {
        return 'hospitals';
    }
}
