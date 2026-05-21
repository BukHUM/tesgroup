<?php

namespace App\Services;

use App\Support\TransactionTables;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Query helpers over vw_transaction_all (live ∪ archive) for listings and stats.
 */
class TransactionUnifiedQueryService
{
    public function baseTableAlias(string $alias = 't'): Builder
    {
        $table = TransactionTables::allTransactions();

        return DB::table($table.' as '.$alias);
    }

    /**
     * Apply the same filters as the transaction index (dates, search, status, waste/hospital/factory/driver).
     */
    public function applyIndexFilters(Builder $query, Request $request, string $startDate, string $endDate, string $alias = 't'): void
    {
        if (! $request->filled('search')) {
            $query->whereBetween($alias.'.doc_date', [$startDate, $endDate]);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search, $alias) {
                $q->where($alias.'.ref_no', 'like', "%{$search}%")
                    ->orWhere($alias.'.id', 'like', "%{$search}%")
                    ->orWhereRaw("CONCAT('TN-', LPAD({$alias}.id, 8, '0')) LIKE ?", ["%{$search}%"])
                    ->orWhere($alias.'.note', 'like', "%{$search}%")
                    ->orWhereExists(function ($sub) use ($search, $alias) {
                        $sub->selectRaw('1')
                            ->from('tb_hospital as h2')
                            ->whereColumn('h2.id', $alias.'.hospital_id')
                            ->where('h2.hospital_name', 'like', "%{$search}%");
                    })
                    ->orWhereExists(function ($sub) use ($search, $alias) {
                        $sub->selectRaw('1')
                            ->from('tb_factory as f2')
                            ->whereColumn('f2.id', $alias.'.factory_id')
                            ->where('f2.full_name', 'like', "%{$search}%");
                    })
                    ->orWhereExists(function ($sub) use ($search, $alias) {
                        $sub->selectRaw('1')
                            ->from('tb_waste_type as w2')
                            ->whereColumn('w2.id', $alias.'.waste_type_id')
                            ->where('w2.waste_name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $status = $request->status;
            if ($status === 'pending') {
                $query->where($alias.'.inactive', 0)
                    ->whereNull($alias.'.time_in')
                    ->where($alias.'.doc_date', '<=', now()->format('Y-m-d'));
            } elseif ($status === 'scheduled') {
                $query->where($alias.'.inactive', 0)
                    ->where($alias.'.doc_date', '>', now()->format('Y-m-d'));
            } elseif ($status === 'in_progress') {
                $query->where($alias.'.inactive', 0)
                    ->whereNotNull($alias.'.time_in')
                    ->whereNull($alias.'.time_out')
                    ->where($alias.'.doc_date', '<=', now()->format('Y-m-d'));
            } elseif ($status === 'completed') {
                $query->where($alias.'.inactive', 0)->whereNotNull($alias.'.time_out');
            } elseif ($status === 'overdue') {
                $query->where($alias.'.inactive', 0)
                    ->whereNull($alias.'.time_out')
                    ->where($alias.'.doc_date', '<', now()->format('Y-m-d'));
            } elseif ($status === 'cancelled') {
                $query->where($alias.'.inactive', 1);
            }
        }

        if ($request->filled('waste_type')) {
            $query->where($alias.'.waste_type_id', $request->waste_type);
        }

        if ($request->filled('hospital_id')) {
            $query->where($alias.'.hospital_id', $request->hospital_id);
        }

        if ($request->filled('factory_id')) {
            $query->where($alias.'.factory_id', $request->factory_id);
        }

        if ($request->filled('driver_id')) {
            $query->where($alias.'.driver_id', $request->driver_id);
        }
    }

    /**
     * @return array{cards: array<int, array<string, mixed>>, total_for_percent: int}
     */
    public function indexStats(Request $request, string $startDate, string $endDate): array
    {
        $mk = function () use ($request, $startDate, $endDate) {
            $q = $this->baseTableAlias('t');
            $this->applyIndexFilters($q, $request, $startDate, $endDate, 't');

            return $q;
        };

        $totalActive = $mk()->where('t.inactive', 0)->count();

        $cards = [
            [
                'title' => 'รายการทั้งหมด',
                'value' => $totalActive,
                'icon' => 'fas fa-clipboard-list',
                'color' => 'primary',
                'subtitle' => $startDate === $endDate ?
                    \Carbon\Carbon::parse($startDate)->format('d/m/Y') :
                    \Carbon\Carbon::parse($startDate)->format('d/m/Y').' - '.\Carbon\Carbon::parse($endDate)->format('d/m/Y'),
                'description' => 'รายการขนส่งมูลฝอยทั้งหมดในระบบ',
                'filter_value' => '',
            ],
            [
                'title' => 'รอถึงวันเก็บขน',
                'value' => $mk()->where('t.inactive', 0)->where('t.doc_date', '>', now()->format('Y-m-d'))->count(),
                'icon' => 'fas fa-calendar-plus',
                'color' => 'purple',
                'subtitle' => 'รายการ',
                'description' => 'สร้างล่วงหน้าจากชุดทำซ้ำ • ยังไม่ถึงวัน doc_date',
                'filter_value' => 'scheduled',
            ],
            [
                'title' => 'รอการดำเนินการ',
                'value' => $mk()->where('t.inactive', 0)->whereNull('t.time_in')->where('t.doc_date', '<=', now()->format('Y-m-d'))->count(),
                'icon' => 'fas fa-clock',
                'color' => 'warning',
                'subtitle' => 'รายการ',
                'description' => 'ถึงวันเก็บขนแล้ว • ยังไม่เช็คอิน',
                'filter_value' => 'pending',
            ],
            [
                'title' => 'กำลังดำเนินการ',
                'value' => $mk()->where('t.inactive', 0)->whereNotNull('t.time_in')->whereNull('t.time_out')->where('t.doc_date', '<=', now()->format('Y-m-d'))->count(),
                'icon' => 'fas fa-truck',
                'color' => 'info',
                'subtitle' => 'รายการ',
                'description' => 'เช็คอินแล้ว • กำลังลงถัง/เก็บขน/สแกน QR Code',
                'filter_value' => 'in_progress',
            ],
            [
                'title' => 'เสร็จสิ้น',
                'value' => $mk()->where('t.inactive', 0)->whereNotNull('t.time_out')->count(),
                'icon' => 'fas fa-check-circle',
                'color' => 'success',
                'subtitle' => 'รายการ',
                'description' => 'ลงลายเซ็นแล้ว หรือ Admin บันทึกเวลาออกแล้ว',
                'filter_value' => 'completed',
            ],
        ];

        return [
            'cards' => $cards,
            'total_for_percent' => $totalActive,
        ];
    }
}
