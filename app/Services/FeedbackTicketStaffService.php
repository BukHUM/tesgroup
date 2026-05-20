<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;

class FeedbackTicketStaffService
{
    /**
     * ชื่อบทบาทที่เลือกมอบหมายได้ (จาก config/feedback.php)
     *
     * @return list<string>
     */
    public function assignableRoleNames(): array
    {
        return config('feedback.assignable_roles', ['System Admin']);
    }

    /**
     * ผู้ใช้ที่มอบหมายเคสได้ — ต้องมีบทบาทตาม config (เช่น System Admin, helpdesk)
     *
     * @return Collection<int, User>
     */
    public function assignableUsers(): Collection
    {
        $roleNames = $this->assignableRoleNames();
        if ($roleNames === []) {
            return collect();
        }

        return User::query()
            ->where('inactive', 0)
            ->whereHas('roles', function ($query) use ($roleNames) {
                $query->whereIn('name', $roleNames)
                    ->where('inactive', 0);
            })
            ->orderBy('full_name')
            ->orderBy('uname')
            ->get();
    }

    public function isAssignableUser(?int $userId): bool
    {
        if (! $userId) {
            return false;
        }

        $roleNames = $this->assignableRoleNames();
        if ($roleNames === []) {
            return false;
        }

        return User::query()
            ->where('id', $userId)
            ->where('inactive', 0)
            ->whereHas('roles', function ($query) use ($roleNames) {
                $query->whereIn('name', $roleNames)
                    ->where('inactive', 0);
            })
            ->exists();
    }
}
