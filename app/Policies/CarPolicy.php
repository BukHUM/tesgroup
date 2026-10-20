<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Car;
use App\Models\User;

final class CarPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyWebPermission(['cars', 'car']);
    }

    public function view(User $user, Car $car): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Car $car): bool
    {
        return $this->viewAny($user);
    }

    /** แก้ไขข้อมูลรถหลายคันพร้อมกัน (เช่น กำหนดประเภทรถ) */
    public function bulkUpdate(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, Car $car): bool
    {
        return $this->viewAny($user);
    }
}
