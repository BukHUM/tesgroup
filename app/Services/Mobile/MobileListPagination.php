<?php

namespace App\Services\Mobile;

use Illuminate\Http\Request;

/**
 * Page / per_page for mobile list APIs (hos / fac).
 */
final class MobileListPagination
{
    public function __construct(
        public readonly int $page,
        public readonly int $perPage,
    ) {}

    public static function fromRequest(Request $request, int $defaultPerPage = 40, int $maxPerPage = 500): self
    {
        $page = max(1, (int) $request->input('page', 1));
        $perPage = min($maxPerPage, max(10, (int) $request->input('per_page', $defaultPerPage)));

        return new self($page, $perPage);
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }

    /**
     * @return array<string, int|bool>
     */
    public function meta(int $total): array
    {
        $lastPage = max(1, (int) ceil($total / $this->perPage));

        return [
            'page' => $this->page,
            'per_page' => $this->perPage,
            'total' => $total,
            'has_more' => $this->page < $lastPage,
            'last_page' => $lastPage,
        ];
    }
}
