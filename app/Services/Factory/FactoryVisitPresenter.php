<?php

namespace App\Services\Factory;

use App\Models\FactoryVisit;
use App\Models\User;
use App\Support\FactoryVisitStatus;
use App\Support\TransactionRefNo;

class FactoryVisitPresenter
{
    /**
     * @return array<string, mixed>
     */
    public function listItem(FactoryVisit $visit): array
    {
        $visit->loadCount([
            'visitTransactions as transactions_total',
            'visitTransactions as transactions_approved' => fn ($q) => $q->where('approval_status', FactoryVisitStatus::APPROVAL_APPROVED),
            'visitTransactions as transactions_pending' => fn ($q) => $q->where('approval_status', FactoryVisitStatus::APPROVAL_PENDING),
        ]);

        return [
            'id' => (int) $visit->id,
            'visit_date' => $visit->visit_date?->format('Y-m-d'),
            'status' => (string) $visit->status,
            'status_label' => $visit->statusLabel(),
            'factory_id' => (int) $visit->factory_id,
            'factory_name' => $visit->factory?->full_name ?? $visit->factory?->shot_name ?? '',
            'car_id' => (int) $visit->car_id,
            'car_no' => $visit->car?->car_no ?? '',
            'driver_id' => (int) ($visit->driver_id ?? 0),
            'driver_name' => trim((string) ($visit->driver?->full_name ?: $visit->driver?->uname ?: '')),
            'route_parent_zone_id' => (int) $visit->route_parent_zone_id,
            'route_label' => $visit->routeParentZone?->routeListLabel() ?? '',
            'route_code_label' => $visit->routeParentZone?->routeCodeLabel() ?? '—',
            'gross_weight_kg' => $visit->gross_weight_kg !== null ? (float) $visit->gross_weight_kg : null,
            'tare_weight_kg' => $visit->tare_weight_kg !== null ? (float) $visit->tare_weight_kg : null,
            'net_weight_kg' => $visit->net_weight_kg !== null ? (float) $visit->net_weight_kg : null,
            'sum_tank_weight_kg' => $visit->sum_tank_weight_kg !== null ? (float) $visit->sum_tank_weight_kg : null,
            'sum_waste_weight_kg' => $visit->sum_waste_weight_kg !== null ? (float) $visit->sum_waste_weight_kg : null,
            'weight_delta_kg' => $visit->weight_delta_kg !== null ? (float) $visit->weight_delta_kg : null,
            'transactions_total' => (int) ($visit->transactions_total ?? 0),
            'transactions_approved' => (int) ($visit->transactions_approved ?? 0),
            'transactions_pending' => (int) ($visit->transactions_pending ?? 0),
            'arrived_at' => $visit->arrived_at?->toIso8601String(),
            'closed_at' => $visit->closed_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(
        FactoryVisit $visit,
        ?User $viewer = null,
        bool $canUseFactoryVisitMenu = false,
    ): array {
        $base = $this->listItem($visit);
        $weighComplete = $visit->gross_weight_kg !== null && $visit->tare_weight_kg !== null;
        $isAdmin = $viewer?->isAdmin() ?? false;

        $transactions = [];
        foreach ($visit->visitTransactions as $pivot) {
            $tx = $pivot->transaction;
            if (! $tx) {
                continue;
            }

            $approval = (string) $pivot->approval_status;
            $isPending = $approval === FactoryVisitStatus::APPROVAL_PENDING;
            $isApproved = $approval === FactoryVisitStatus::APPROVAL_APPROVED;
            $requestEditBy = (int) ($tx->request_edit_by ?? 0);
            $awaitingEditApproval = $isApproved && $requestEditBy > 0;

            $details = $tx->details
                ->where('inactive', 0)
                ->sortBy('seq')
                ->values()
                ->map(function ($dtl) {
                    return [
                        'id' => (int) $dtl->id,
                        'qrcode' => $dtl->displayQrcode() ?? '',
                        'gross_weight' => round((float) ($dtl->tank_waste_weight ?? 0), 2),
                        'tank_weight' => round((float) ($dtl->tank_weight ?? 0), 2),
                        'waste_weight' => round((float) ($dtl->waste_weight ?? 0), 2),
                    ];
                })
                ->all();

            $transactions[] = [
                'transaction_id' => (int) $tx->id,
                'ref_no' => TransactionRefNo::display($tx->ref_no, $tx->id),
                'hospital_name' => $tx->hospital?->hospital_name ?? '',
                'approval_status' => $approval,
                'approved_at' => $pivot->approved_at?->toIso8601String(),
                'sum_tank_weight_kg' => round((float) $tx->details->where('inactive', 0)->sum('tank_weight'), 2),
                'sum_waste_weight_kg' => round((float) $tx->details->where('inactive', 0)->sum('waste_weight'), 2),
                'details' => $details,
                'request_edit_by' => $requestEditBy > 0 ? $requestEditBy : null,
                'awaiting_edit_approval' => $awaitingEditApproval,
                'can_edit_cargo_weights' => $canUseFactoryVisitMenu && $weighComplete && $isPending,
                'can_request_weight_edit' => $canUseFactoryVisitMenu && $weighComplete && $isApproved && ! $awaitingEditApproval,
                'can_reopen_for_edit' => $canUseFactoryVisitMenu && $weighComplete && $isApproved && $isAdmin,
            ];
        }

        $base['transactions'] = $transactions;

        return $base;
    }
}
