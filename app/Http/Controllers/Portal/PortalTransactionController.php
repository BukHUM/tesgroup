<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\Portal\CustomerPortalQueryService;
use App\Services\Portal\PortalCollectionConfirmPresenter;
use App\Services\Portal\PortalPersonnelPresenter;
use App\Services\Portal\PortalTransactionLinks;
use App\Support\PortalListFilters;
use App\Support\PortalSession;
use App\Support\PortalTransactionTab;
use App\Support\TransactionListStatus;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalTransactionController extends Controller
{
    public function __construct(
        private readonly CustomerPortalQueryService $portalQuery,
        private readonly PortalPersonnelPresenter $personnel,
        private readonly PortalTransactionLinks $links,
        private readonly PortalCollectionConfirmPresenter $confirmPresenter,
    ) {}

    public function index(Request $request): View
    {
        $hospitalId = (int) PortalSession::hospitalId();
        PortalSession::assertHospitalAllowed($hospitalId);

        $tab = PortalTransactionTab::normalize($request->query('tab'));
        $filters = PortalListFilters::fromRequest($request);
        $hospital = $this->portalQuery->hospital($hospitalId);
        abort_if(! $hospital, 404);

        $transactions = $this->portalQuery->paginatedForTab($hospitalId, $tab, $filters);
        $transactionIds = $transactions->getCollection()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $awaitingConfirm = $this->confirmPresenter->batchAwaitingCustomerConfirm($transactionIds);
        $portalSyncStates = $this->confirmPresenter->batchPortalSyncStates($transactionIds);
        $portalDeferredFlags = $this->confirmPresenter->batchPortalDeferredFlags($transactionIds);

        return view('portal.transactions.index', [
            'hospital' => $hospital,
            'tab' => $tab,
            'filters' => $filters,
            'wasteTypes' => $this->portalQuery->wasteTypesForHospital($hospitalId),
            'tabs' => PortalTransactionTab::labels(),
            'tabCounts' => $this->portalQuery->tabCounts($hospitalId),
            'transactions' => $transactions,
            'awaitingConfirm' => $awaitingConfirm,
            'portalSyncStates' => $portalSyncStates,
            'portalDeferredFlags' => $portalDeferredFlags,
            'displayName' => session(PortalSession::KEY_DISPLAY_NAME),
            'allowedHospitalCount' => count(PortalSession::allowedHospitalIds()),
        ]);
    }

    public function show(int $transaction): View
    {
        $hospitalId = (int) PortalSession::hospitalId();
        PortalSession::assertHospitalAllowed($hospitalId);

        $row = $this->portalQuery->findForPortal($hospitalId, $transaction);
        abort_if(! $row, 404);

        $hospital = $this->portalQuery->hospital($hospitalId);
        $confirmReview = $this->confirmPresenter->forTransaction($row);
        $portalSyncState = $confirmReview['portal_sync_state'] ?? '';
        $portalDeferred = (($confirmReview['status']['portal_deferred'] ?? false) === true);
        $portalBadge = TransactionListStatus::portalListBadge(
            $row,
            is_string($portalSyncState) && $portalSyncState !== '' ? $portalSyncState : null,
            $portalDeferred,
        );

        return view('portal.transactions.show', [
            'hospital' => $hospital,
            'transaction' => $row,
            'portalBadge' => $portalBadge,
            'driverName' => $this->personnel->resolvedDriverName($row),
            'workerNames' => $this->personnel->workerNames($row),
            'timeIn' => $this->portalQuery->formatTime($row->time_in),
            'timeOut' => $this->portalQuery->formatTime($row->time_out),
            'actualTimeIn' => $this->portalQuery->formatActualTime($row->checked_in_at, $row->doc_date),
            'actualTimeOut' => $this->portalQuery->formatActualTime($row->hospital_checked_out_at, $row->doc_date),
            'confirmationConfirmer' => $this->portalQuery->confirmationConfirmer($row),
            'links' => $this->links->for($row),
            'displayName' => session(PortalSession::KEY_DISPLAY_NAME),
            'allowedHospitalCount' => count(PortalSession::allowedHospitalIds()),
            'tab' => PortalTransactionTab::categoryForRow($row),
            'resolutionEvents' => $this->portalQuery->resolutionEventsForTransaction((int) $row->id),
            'confirmReview' => $confirmReview,
            'confirmationStatus' => $confirmReview['status'],
        ]);
    }
}
