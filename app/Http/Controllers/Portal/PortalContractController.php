<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\Portal\CustomerPortalQueryService;
use App\Support\PortalSession;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PortalContractController extends Controller
{
    public function __construct(
        private readonly CustomerPortalQueryService $portalQuery,
    ) {}

    public function show(): View
    {
        $hospitalId = (int) PortalSession::hospitalId();
        PortalSession::assertHospitalAllowed($hospitalId);

        $hospital = $this->portalQuery->hospital($hospitalId);
        abort_if(! $hospital, 404);

        return view('portal.contract', [
            'hospital' => $hospital,
            'contract' => $this->portalQuery->contractSummary($hospital),
            'hasContractDocument' => $this->portalQuery->hasContractDocument($hospital),
            'scheduleDisplay' => $this->portalQuery->collectionScheduleDisplay($hospital),
            'scheduleStrict' => (bool) $hospital->collection_schedule_strict,
            'displayName' => session(PortalSession::KEY_DISPLAY_NAME),
            'allowedHospitalCount' => count(PortalSession::allowedHospitalIds()),
        ]);
    }

    public function download(): BinaryFileResponse
    {
        $hospitalId = (int) PortalSession::hospitalId();
        PortalSession::assertHospitalAllowed($hospitalId);

        abort_unless(config('portal.features.contract_download', true), 404);

        $hospital = $this->portalQuery->hospital($hospitalId);
        abort_if(! $hospital || ! $this->portalQuery->hasContractDocument($hospital), 404);

        $disk = Storage::disk('public');
        $path = $hospital->contract_document_path;
        abort_unless($disk->exists($path), 404);

        $filename = $hospital->contract_document_original_name ?: basename($path);

        return response()->download($disk->path($path), $filename);
    }
}
