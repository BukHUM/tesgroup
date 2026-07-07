<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\Mobile\MobileDocA5PngService;
use App\Services\Mobile\TransactionCustomerConfirmationService;
use App\Services\Portal\CustomerPortalQueryService;
use App\Services\Portal\PortalCollectionConfirmPresenter;
use App\Support\PortalSession;
use App\Support\PortalSyncState;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalTransactionConfirmController extends Controller
{
    public function __construct(
        private readonly CustomerPortalQueryService $portalQuery,
        private readonly TransactionCustomerConfirmationService $confirmation,
        private readonly MobileDocA5PngService $docA5,
        private readonly PortalCollectionConfirmPresenter $confirmPresenter,
    ) {}

    public function confirm(Request $request, int $transaction): RedirectResponse
    {
        $hospitalId = (int) PortalSession::hospitalId();
        PortalSession::assertHospitalAllowed($hospitalId);

        $request->validate([
            'pin' => 'required|string|size:6',
        ]);

        $row = $this->portalQuery->findForPortal($hospitalId, $transaction);
        abort_if(! $row, 404);

        $txn = Transaction::query()->where('id', $transaction)->where('inactive', 0)->first();
        abort_if(! $txn, 404);

        $review = $this->confirmPresenter->forTransaction($txn);
        if (($review['portal_sync_state'] ?? '') !== PortalSyncState::READY_TO_CONFIRM) {
            return redirect()
                ->route('portal.transactions.show', ['transaction' => $transaction])
                ->with('portal_error', 'ยังไม่พร้อมยืนยัน — รอทีมเก็บขนบันทึกข้อมูลให้ครบก่อน');
        }

        $lineUserId = session(PortalSession::KEY_LINE_USER_ID);
        $result = $this->confirmation->confirmWithPin(
            $txn,
            (string) $request->input('pin'),
            'portal',
            is_string($lineUserId) ? $lineUserId : null,
            null,
        );

        if (! ($result['ok'] ?? false)) {
            return redirect()
                ->route('portal.transactions.show', ['transaction' => $transaction])
                ->with('portal_error', (string) ($result['message'] ?? 'ยืนยันไม่สำเร็จ'));
        }

        return redirect()
            ->route('portal.transactions.show', ['transaction' => $transaction])
            ->with('portal_success', 'ยืนยันน้ำหนักสำเร็จ');
    }

    public function receipt(Request $request, int $transaction): View|RedirectResponse
    {
        $hospitalId = (int) PortalSession::hospitalId();
        PortalSession::assertHospitalAllowed($hospitalId);

        $row = $this->portalQuery->findForPortal($hospitalId, $transaction);
        abort_if(! $row, 404);

        if ($row->customer_confirmed_at === null) {
            return view('portal.transactions.receipt', [
                'hospital' => $this->portalQuery->hospital($hospitalId),
                'transaction' => $row,
                'previewB64' => '',
                'notReady' => true,
                'displayName' => session(PortalSession::KEY_DISPLAY_NAME),
                'allowedHospitalCount' => count(PortalSession::allowedHospitalIds()),
            ]);
        }

        $txn = $this->docA5->resolveTransaction((string) ($row->ref_no ?? $row->id));
        abort_if($txn === null, 404);

        $manifest = $this->docA5->renderManifest($txn, 'receipt');
        $previewB64 = '';
        foreach ($manifest as $item) {
            if (($item['DOC'] ?? '') === 'receipt' || isset($item['URL'])) {
                $previewB64 = (string) ($item['URL'] ?? '');
                break;
            }
        }

        return view('portal.transactions.receipt', [
            'hospital' => $this->portalQuery->hospital($hospitalId),
            'transaction' => $row,
            'previewB64' => $previewB64,
            'displayName' => session(PortalSession::KEY_DISPLAY_NAME),
            'allowedHospitalCount' => count(PortalSession::allowedHospitalIds()),
        ]);
    }
}
