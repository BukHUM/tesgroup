<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Hospital;
use App\Services\Portal\CustomerPortalQueryService;
use App\Services\Portal\PortalAuthService;
use App\Services\Portal\PortalCollectionConfirmPresenter;
use App\Services\Portal\PortalHospitalRememberService;
use App\Support\PortalRedirects;
use App\Support\PortalSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PortalHospitalController extends Controller
{
    public function __construct(
        private readonly PortalAuthService $auth,
        private readonly CustomerPortalQueryService $portalQuery,
        private readonly PortalHospitalRememberService $remember,
        private readonly PortalCollectionConfirmPresenter $confirmPresenter,
    ) {}

    public function select(): View|RedirectResponse
    {
        $ids = PortalSession::allowedHospitalIds();

        if ($ids === []) {
            return PortalRedirects::loginNoHospitalAccess();
        }

        if (count($ids) === 1) {
            $this->auth->selectHospital($ids[0]);

            return redirect()->route('portal.dashboard');
        }

        $hospitals = Hospital::query()
            ->whereIn('id', $ids)
            ->orderBy('hospital_name')
            ->get(['id', 'hospital_name', 'hospital_code']);

        $cards = $hospitals->map(function (Hospital $h) {
            $upcoming = $this->portalQuery->upcomingSummary((int) $h->id);
            $contract = $this->portalQuery->contractSummary($h);

            return [
                'id' => $h->id,
                'name' => $h->hospital_name,
                'code' => $h->hospital_code,
                'upcoming_count' => $upcoming['upcoming_count'],
                'contract_status' => $contract['contract_status'],
                'contract_status_label' => $contract['contract_status_label'],
                'awaiting_confirm' => $this->confirmPresenter->countAwaitingForHospital((int) $h->id),
            ];
        });

        $lastId = $this->remember->rememberedHospitalId($ids);

        return view('portal.hospitals.select', [
            'hospitals' => $cards,
            'displayName' => session(PortalSession::KEY_DISPLAY_NAME),
            'lastHospitalId' => $lastId,
        ]);
    }

    public function choose(int $hospital): RedirectResponse
    {
        PortalSession::assertHospitalAllowed($hospital);
        $this->auth->selectHospital($hospital);

        return redirect()->route('portal.dashboard');
    }
}
