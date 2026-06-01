<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\Portal\PortalPdpaService;
use App\Support\PortalSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalPdpaController extends Controller
{
    public function __construct(
        private readonly PortalPdpaService $pdpa,
    ) {}

    public function policy(): View
    {
        return view('portal.pdpa.policy', [
            'policyUrl' => $this->pdpa->policyUrl(),
            'version' => $this->pdpa->currentVersion(),
        ]);
    }

    public function consent(Request $request): View|RedirectResponse
    {
        if (! PortalSession::isAuthenticated()) {
            return redirect()->route('portal.login');
        }

        if (! $this->pdpa->isRequired() || $this->pdpa->hasConsent()) {
            return redirect()->route($this->postConsentRoute());
        }

        return view('portal.pdpa.consent', [
            'version' => $this->pdpa->currentVersion(),
            'policyUrl' => $this->pdpa->policyUrl(),
            'displayName' => session(PortalSession::KEY_DISPLAY_NAME),
        ]);
    }

    public function accept(Request $request): RedirectResponse
    {
        if (! PortalSession::isAuthenticated()) {
            return redirect()->route('portal.login');
        }

        $request->validate([
            'accept' => 'accepted',
        ]);

        $this->pdpa->recordConsent();

        return redirect()->route($this->postConsentRoute())
            ->with('success', 'บันทึกการยินยอมแล้ว');
    }

    private function postConsentRoute(): string
    {
        $ids = PortalSession::allowedHospitalIds();
        if (count($ids) > 1 && ! PortalSession::hospitalId()) {
            return 'portal.hospitals.select';
        }

        return 'portal.dashboard';
    }
}
