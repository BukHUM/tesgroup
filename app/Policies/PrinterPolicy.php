<?php

declare(strict_types=1);

namespace App\Policies;

use App\Policies\Concerns\ChecksWebPermission;

final class PrinterPolicy
{
    use ChecksWebPermission;

    protected function permissionKeys(): string|array
    {
        return 'printers';
    }
}
