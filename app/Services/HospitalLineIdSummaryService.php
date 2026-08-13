<?php

namespace App\Services;

use App\Models\Hospital;
use App\Models\HospitalLineRecipient;
use App\Models\HospitalPortalAccess;
use App\Models\LinePendingLink;
use App\Support\LineUserDisplay;
use App\Support\SchemaCache;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class HospitalLineIdSummaryService
{
    /**
     * @return array{
     *     rows: Collection<int, array<string, mixed>>,
     *     stats: array{total: int, linked: int, pending: int, hospitals: int}
     * }
     */
    public function summarize(?string $search = null, ?int $hospitalId = null, string $status = 'linked'): array
    {
        $grouped = $this->groupedRows();

        if ($hospitalId !== null && $hospitalId > 0) {
            $grouped = $grouped->filter(function (array $row) use ($hospitalId) {
                foreach ($row['hospitals'] as $hospital) {
                    if ((int) $hospital['id'] === $hospitalId) {
                        return true;
                    }
                }

                return false;
            })->values();
        }

        $search = trim((string) $search);
        if ($search !== '') {
            $needle = Str::lower($search);
            $grouped = $grouped->filter(function (array $row) use ($needle) {
                if (str_contains(Str::lower((string) $row['line_user_id']), $needle)) {
                    return true;
                }
                if (str_contains(Str::lower((string) ($row['display_name'] ?? '')), $needle)) {
                    return true;
                }
                foreach ($row['hospitals'] as $hospital) {
                    if (str_contains(Str::lower((string) $hospital['name']), $needle)) {
                        return true;
                    }
                    if (str_contains(Str::lower((string) ($hospital['code'] ?? '')), $needle)) {
                        return true;
                    }
                }

                return false;
            })->values();
        }

        $stats = [
            'total' => $grouped->count(),
            'linked' => $grouped->where('is_pending', false)->count(),
            'pending' => $grouped->where('is_pending', true)->count(),
            'hospitals' => $grouped
                ->flatMap(fn (array $row) => collect($row['hospitals'])->pluck('id'))
                ->unique()
                ->count(),
        ];

        $filtered = match ($status) {
            'pending' => $grouped->where('is_pending', true)->values(),
            'all' => $grouped,
            default => $grouped->where('is_pending', false)->values(),
        };

        return [
            'rows' => $filtered,
            'stats' => $stats,
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function groupedRows(): Collection
    {
        /** @var array<string, array<string, mixed>> $byLine */
        $byLine = [];

        if (SchemaCache::hasTable('tb_hospital_line_recipient')) {
            HospitalLineRecipient::query()
                ->with(['hospital:id,hospital_name,hospital_code,inactive'])
                ->orderBy('id')
                ->get()
                ->each(function (HospitalLineRecipient $recipient) use (&$byLine) {
                    $lineId = trim((string) $recipient->line_user_id);
                    if ($lineId === '') {
                        return;
                    }
                    $this->ensureRow($byLine, $lineId, $recipient->display_name, $recipient->line_picture_url);
                    $hospital = $recipient->hospital;
                    $byLine[$lineId]['hospitals'][] = [
                        'id' => (int) $recipient->hospital_id,
                        'name' => $hospital?->hospital_name ?: ('โรงพยาบาล #'.$recipient->hospital_id),
                        'code' => $hospital?->hospital_code,
                        'inactive' => (int) ($hospital?->inactive ?? 0) === 1,
                        'role' => $recipient->role ?: 'primary',
                        'role_label' => $recipient->role === 'backup' ? 'สำรอง' : 'หลัก',
                        'source' => 'notify',
                        'source_label' => 'แจ้งเตือน LINE',
                        'is_active' => (bool) $recipient->is_active,
                        'linked_at' => $recipient->linked_at,
                    ];
                });
        }

        if (SchemaCache::hasTable('tb_hospital_portal_access')) {
            HospitalPortalAccess::query()
                ->where('auth_type', HospitalPortalAccess::AUTH_LINE)
                ->whereNotNull('line_user_id')
                ->with(['hospital:id,hospital_name,hospital_code,inactive'])
                ->orderBy('id')
                ->get()
                ->each(function (HospitalPortalAccess $access) use (&$byLine) {
                    $lineId = trim((string) $access->line_user_id);
                    if ($lineId === '') {
                        return;
                    }
                    $this->ensureRow($byLine, $lineId, $access->display_name, null);
                    $hospital = $access->hospital;
                    $byLine[$lineId]['hospitals'][] = [
                        'id' => (int) $access->hospital_id,
                        'name' => $hospital?->hospital_name ?: ('โรงพยาบาล #'.$access->hospital_id),
                        'code' => $hospital?->hospital_code,
                        'inactive' => (int) ($hospital?->inactive ?? 0) === 1,
                        'role' => 'portal',
                        'role_label' => 'พอร์ทัล',
                        'source' => 'portal',
                        'source_label' => 'พอร์ทัลลูกค้า',
                        'is_active' => (bool) $access->is_active,
                        'linked_at' => $access->granted_at ?? $access->created_at,
                    ];
                });
        }

        if (SchemaCache::hasTable('tb_line_pending_link')) {
            LinePendingLink::query()
                ->orderByDesc('last_seen_at')
                ->get()
                ->each(function (LinePendingLink $pending) use (&$byLine) {
                    $lineId = trim((string) $pending->line_user_id);
                    if ($lineId === '') {
                        return;
                    }
                    $this->ensureRow($byLine, $lineId, $pending->display_name, $pending->line_picture_url);
                    $byLine[$lineId]['last_seen_at'] = $pending->last_seen_at;
                });
        }

        return collect($byLine)
            ->map(function (array $row) {
                $row['is_pending'] = $row['hospitals'] === [];
                $row['hospital_count'] = count($row['hospitals']);
                $row['label'] = LineUserDisplay::label($row['line_user_id'], $row['display_name'])
                    ?: $row['display_name']
                    ?: $row['line_user_id'];

                return $row;
            })
            ->sortBy(function (array $row) {
                return Str::lower((string) ($row['display_name'] ?: $row['line_user_id']));
            })
            ->values();
    }

    /**
     * @param  array<string, array<string, mixed>>  $byLine
     */
    private function ensureRow(array &$byLine, string $lineId, ?string $displayName, ?string $pictureUrl): void
    {
        if (! isset($byLine[$lineId])) {
            $byLine[$lineId] = [
                'line_user_id' => $lineId,
                'display_name' => trim((string) $displayName) !== '' ? trim((string) $displayName) : null,
                'picture_url' => $pictureUrl,
                'hospitals' => [],
                'last_seen_at' => null,
            ];

            return;
        }

        if ($byLine[$lineId]['display_name'] === null && trim((string) $displayName) !== '') {
            $byLine[$lineId]['display_name'] = trim((string) $displayName);
        }
        if ($byLine[$lineId]['picture_url'] === null && filled($pictureUrl)) {
            $byLine[$lineId]['picture_url'] = $pictureUrl;
        }
    }

    /**
     * @return Collection<int, Hospital>
     */
    public function hospitalOptions(): Collection
    {
        if (! SchemaCache::hasTable('tb_hospital')) {
            return collect();
        }

        return Hospital::query()
            ->where('inactive', 0)
            ->orderBy('hospital_name')
            ->get(['id', 'hospital_name', 'hospital_code']);
    }
}
