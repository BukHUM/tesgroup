<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\UserPreference;
use Illuminate\Contracts\Auth\Factory as AuthFactory;

/**
 * Per-user UI preferences, loaded with ONE query per request and cached for the rest of it.
 * Bound as `scoped` in ProjectServiceProvider (fresh per request / queue job).
 * Guests get defaults; writes for guests are ignored.
 */
final class UserPreferences
{
    /** @var array<string, mixed>|null */
    private ?array $loaded = null;

    public function __construct(private readonly AuthFactory $auth) {}

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $userId = $this->userId();

        if ($userId === null) {
            return;
        }

        UserPreference::query()->updateOrCreate(['user_id' => $userId, 'key' => $key], ['value' => $value]);

        if ($this->loaded !== null) {
            $this->loaded[$key] = $value;
        }
    }

    /** @return array<string, mixed> */
    private function all(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }

        $userId = $this->userId();

        return $this->loaded = $userId === null
            ? []
            : UserPreference::query()->where('user_id', $userId)->pluck('value', 'key')->all();
    }

    private function userId(): int|string|null
    {
        return $this->auth->guard()->id();
    }
}
