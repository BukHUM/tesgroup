<?php

namespace App\Support;

use Illuminate\Http\Request;

final class PortalListFilters
{
    public function __construct(
        public readonly ?string $dateFrom,
        public readonly ?string $dateTo,
        public readonly ?string $search,
        public readonly ?int $wasteTypeId,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $dateFrom = $request->filled('date_from') ? (string) $request->input('date_from') : null;
        $dateTo = $request->filled('date_to') ? (string) $request->input('date_to') : null;
        $search = trim((string) $request->input('search', ''));
        $wasteTypeId = $request->filled('waste_type_id') ? (int) $request->input('waste_type_id') : null;

        if ($search === '') {
            $search = null;
        }

        if ($wasteTypeId !== null && $wasteTypeId <= 0) {
            $wasteTypeId = null;
        }

        return new self($dateFrom, $dateTo, $search, $wasteTypeId);
    }

    public function hasSearch(): bool
    {
        return $this->search !== null && $this->search !== '';
    }

    public function hasDateRange(): bool
    {
        return $this->dateFrom !== null || $this->dateTo !== null;
    }

    public function hasAny(): bool
    {
        return $this->hasSearch() || $this->hasDateRange() || $this->wasteTypeId !== null;
    }

    /**
     * @return array<string, string|null>
     */
    public function queryParams(): array
    {
        return array_filter([
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
            'search' => $this->search,
            'waste_type_id' => $this->wasteTypeId,
        ], fn ($v) => $v !== null && $v !== '');
    }
}
