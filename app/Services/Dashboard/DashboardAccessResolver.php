<?php

namespace App\Services\Dashboard;

use App\Models\Dashboard;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class DashboardAccessResolver
{
    public const SESSION_KEY = 'dashboard_preview_code';

    /** @var array<string, bool> */
    private array $codeExistsMemo = [];

    /**
     * @return Collection<int, Dashboard>
     */
    public function allowedFor(User $user): Collection
    {
        if ($user->isAdmin()) {
            return Dashboard::query()->active()->orderBy('sort_order')->orderBy('name')->get();
        }

        $user->loadMissing('roles');

        $roleIds = $user->roles
            ->filter(fn ($role) => (int) $role->inactive === 0)
            ->pluck('id')
            ->unique()
            ->values();

        if ($roleIds->isEmpty()) {
            return $this->fallbackDashboards();
        }

        return Dashboard::query()
            ->active()
            ->whereHas('roles', fn ($q) => $q->whereIn('tb_roles.id', $roleIds))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->unique('id')
            ->values();
    }

    public function resolveActive(User $user, ?Request $request = null, ?Collection $allowed = null): ?Dashboard
    {
        $allowed ??= $this->allowedFor($user);
        if ($allowed->isEmpty()) {
            return null;
        }

        $previewCode = $request?->query('dashboard') ?? session(self::SESSION_KEY);
        if ($previewCode && $this->canAccess($user, (string) $previewCode, $allowed)) {
            $dashboard = $allowed->firstWhere('code', $previewCode)
                ?? ($user->isAdmin() ? Dashboard::query()->active()->where('code', $previewCode)->first() : null);
            if ($dashboard) {
                return $dashboard;
            }
        } elseif ($previewCode && session(self::SESSION_KEY) === $previewCode) {
            session()->forget(self::SESSION_KEY);
        }

        if ($allowed->count() === 1) {
            return $allowed->first();
        }

        $default = $this->defaultForUser($user, $allowed);
        if ($default) {
            return $default;
        }

        return $allowed->first();
    }

    public function canAccess(User $user, string $code, ?Collection $allowed = null): bool
    {
        if ($allowed !== null && $allowed->contains(fn (Dashboard $d) => $d->code === $code)) {
            return true;
        }

        if ($user->isAdmin()) {
            if ($allowed !== null) {
                return false;
            }

            return $this->codeExistsMemo[$code] ??= Dashboard::query()
                ->active()
                ->where('code', $code)
                ->exists();
        }

        $allowed ??= $this->allowedFor($user);

        return $allowed->contains(fn (Dashboard $d) => $d->code === $code);
    }

    public function persistPreview(User $user, string $code): void
    {
        if (! $this->canAccess($user, $code)) {
            return;
        }

        session([self::SESSION_KEY => $code]);
    }

    private function defaultForUser(User $user, Collection $allowed): ?Dashboard
    {
        $user->loadMissing([
            'roles.dashboards' => fn ($q) => $q->where('tb_dashboards.inactive', 0),
        ]);

        foreach ($user->roles->filter(fn ($r) => (int) $r->inactive === 0) as $role) {
            $default = $role->dashboards->first(fn ($d) => (bool) ($d->pivot->is_default ?? false));
            if ($default && $allowed->contains('id', $default->id)) {
                return $allowed->firstWhere('id', $default->id);
            }
        }

        return null;
    }

    /**
     * @return Collection<int, Dashboard>
     */
    private function fallbackDashboards(): Collection
    {
        $default = Dashboard::query()->active()->where('code', Dashboard::CODE_DEFAULT)->get();

        return $default->isNotEmpty()
            ? $default
            : Dashboard::query()->active()->orderBy('sort_order')->limit(1)->get();
    }
}
