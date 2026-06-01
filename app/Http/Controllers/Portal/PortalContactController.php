<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\PortalContactRequest;
use App\Services\Portal\CustomerPortalQueryService;
use App\Services\Portal\PortalPdpaService;
use App\Support\PortalSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class PortalContactController extends Controller
{
    public function __construct(
        private readonly CustomerPortalQueryService $portalQuery,
        private readonly PortalPdpaService $pdpa,
    ) {}

    public function show(): View|RedirectResponse
    {
        abort_unless(config('portal.features.contact_request', true), 404);

        $hospitalId = (int) PortalSession::hospitalId();
        PortalSession::assertHospitalAllowed($hospitalId);

        $hospital = $this->portalQuery->hospital($hospitalId);
        abort_if(! $hospital, 404);

        return view('portal.contact', [
            'hospital' => $hospital,
            'displayName' => session(PortalSession::KEY_DISPLAY_NAME),
            'allowedHospitalCount' => count(PortalSession::allowedHospitalIds()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(config('portal.features.contact_request', true), 404);

        $hospitalId = (int) PortalSession::hospitalId();
        PortalSession::assertHospitalAllowed($hospitalId);

        $validated = $request->validate([
            'contact_name' => 'required|string|max:120',
            'contact_phone' => 'nullable|string|max:40',
            'contact_email' => 'nullable|email|max:120',
            'message' => 'required|string|max:2000',
        ]);

        $subject = $this->pdpa->subjectKey();
        [$authType, $subjectKey] = $this->parseSubject($subject);

        $row = PortalContactRequest::query()->create([
            'hospital_id' => $hospitalId,
            'auth_type' => $authType,
            'subject_key' => $subjectKey,
            'contact_name' => $validated['contact_name'],
            'contact_phone' => $validated['contact_phone'] ?? null,
            'contact_email' => $validated['contact_email'] ?? null,
            'message' => $validated['message'],
            'status' => PortalContactRequest::STATUS_PENDING,
            'ip_address' => $request->ip(),
        ]);

        Log::channel('portal')->info('portal.contact_request', [
            'id' => $row->id,
            'hospital_id' => $hospitalId,
        ]);

        return redirect()->route('portal.dashboard')
            ->with('success', 'ส่งคำขอแล้ว — ทีม TES จะติดต่อกลับโดยเร็ว');
    }

    /**
     * @return array{0: string, 1: ?string}
     */
    private function parseSubject(?string $subject): array
    {
        if ($subject === null || $subject === '') {
            return [session(PortalSession::KEY_AUTH_TYPE, 'web'), null];
        }

        $pos = strpos($subject, ':');

        return $pos === false
            ? [$subject, null]
            : [substr($subject, 0, $pos), substr($subject, $pos + 1)];
    }
}
