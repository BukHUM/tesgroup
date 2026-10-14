<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Remembers which collapsible panels (<x-ui.panel>) each user has expanded.
 * Stored in UserPreferences under "panels" as a list of panel keys (default: all collapsed).
 */
final class PanelState
{
    public const PREFERENCE_KEY = 'panels';

    /** Dotted slug, e.g. settings.integrations.line (max 5 segments). */
    public const KEY_PATTERN = '/^[a-z0-9-]+(\.[a-z0-9-]+){0,4}$/';

    /** Upper bound of remembered keys per user (oldest dropped first). */
    public const MAX_STORED = 200;

    public function __construct(private readonly UserPreferences $preferences) {}

    public function isOpen(string $key): bool
    {
        return in_array($key, $this->expanded(), true);
    }

    public function set(string $key, bool $expanded): void
    {
        $keys = array_values(array_diff($this->expanded(), [$key]));

        if ($expanded) {
            $keys[] = $key;
        }

        $this->preferences->set(self::PREFERENCE_KEY, array_slice($keys, -self::MAX_STORED));
    }

    /** @return list<string> */
    public function expanded(): array
    {
        return array_values(array_filter((array) $this->preferences->get(self::PREFERENCE_KEY, []), 'is_string'));
    }
}
