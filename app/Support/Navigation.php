<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;

/**
 * Builds the sidebar from config/navigation.php for the current user:
 * permission filtering, active item/group, and the user's saved expand/collapse state.
 * Bound as `scoped`; shared with the layout by a view composer (ProjectServiceProvider).
 *
 * @phpstan-type Item array{label: string, icon: ?string, url: string, active: bool}
 * @phpstan-type Entry array{key: string, label: string, icon: ?string, url: ?string, active: bool, open: bool, items: list<Item>}
 */
final class Navigation
{
    public const PREFERENCE_KEY = 'sidebar';

    /** @var list<Entry>|null */
    private ?array $entries = null;

    public function __construct(
        private readonly UserPreferences $preferences,
        private readonly Gate $gate,
        private readonly Request $request,
    ) {}

    /** Keys of every group in the config — the whitelist for saving state. @return list<string> */
    public static function groupKeys(): array
    {
        return collect((array) config('navigation', []))
            ->filter(fn (array $entry): bool => isset($entry['items']))
            ->pluck('key')
            ->values()
            ->all();
    }

    /** @return list<Entry> */
    public function entries(): array
    {
        if ($this->entries !== null) {
            return $this->entries;
        }

        $saved = $this->savedExpanded();
        $entries = [];

        foreach ((array) config('navigation', []) as $entry) {
            $key = $this->assertKey($entry['key'] ?? '');

            if (isset($entry['items'])) {
                $items = array_values(array_filter(array_map($this->item(...), $entry['items'])));

                if ($items === []) {
                    continue; // nothing the user may see
                }

                $active = in_array(true, array_column($items, 'active'), true);

                $entries[] = [
                    'key' => $key, 'label' => $entry['label'], 'icon' => $entry['icon'] ?? null, 'url' => null,
                    'active' => $active, 'open' => $active || in_array($key, $saved, true), 'items' => $items,
                ];

                continue;
            }

            if ($link = $this->item($entry)) {
                $entries[] = [...$link, 'key' => $key, 'open' => false, 'items' => []];
            }
        }

        return $this->entries = $this->enforceAccordion($entries);
    }

    /**
     * Only one group may stay open: the active page's group wins; otherwise the first saved group.
     *
     * @param  list<Entry>  $entries
     * @return list<Entry>
     */
    private function enforceAccordion(array $entries): array
    {
        $hasActiveGroup = in_array(true, array_column($entries, 'active'), true);

        if ($hasActiveGroup) {
            return array_map(
                static fn (array $entry): array => [...$entry, 'open' => $entry['active'] && $entry['items'] !== []],
                $entries,
            );
        }

        $opened = false;

        return array_map(static function (array $entry) use (&$opened): array {
            $open = $entry['open'] && $entry['items'] !== [] && ! $opened;
            if ($open) {
                $opened = true;
            }

            return [...$entry, 'open' => $open];
        }, $entries);
    }

    public function isCollapsed(): bool
    {
        return (bool) ($this->preferences->get(self::PREFERENCE_KEY)['collapsed'] ?? false);
    }

    /** Initial state for the Alpine `sidebar` component. @return array{expanded: list<string>, collapsed: bool, url: string} */
    public function clientState(): array
    {
        return [
            'expanded' => array_values(array_column(array_filter($this->entries(), fn (array $e): bool => $e['open']), 'key')),
            'collapsed' => $this->isCollapsed(),
            'url' => route('preferences.sidebar.update'),
        ];
    }

    /** @param array<string, mixed> $item @return Item|null */
    private function item(array $item): ?array
    {
        if (! Route::has($item['route'])) {
            return null; // tests/Feature/Navigation/NavigationConfigTest guarantees this never happens in the real config
        }

        if (isset($item['can']) && ! $this->gate->allows($item['can'])) {
            return null;
        }

        return [
            'label' => $item['label'],
            'icon' => $item['icon'] ?? null,
            'url' => route($item['route']),
            'active' => $this->request->routeIs($item['active'] ?? $item['route']),
        ];
    }

    /** @return list<string> */
    private function savedExpanded(): array
    {
        $expanded = $this->preferences->get(self::PREFERENCE_KEY)['expanded'] ?? [];

        return array_values(array_intersect((array) $expanded, self::groupKeys()));
    }

    private function assertKey(string $key): string
    {
        if (! preg_match('/^[a-z0-9-]+$/', $key)) {
            throw new InvalidArgumentException("Invalid navigation key [{$key}] in config/navigation.php");
        }

        return $key;
    }
}
