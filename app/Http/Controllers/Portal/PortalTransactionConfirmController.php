<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\Mobile\MobileDocA5PngService;
use App\Services\Mobile\TransactionCustomerConfirmationService;
use App\Services\Portal\CustomerPortalQueryService;
use App\Services\Portal\PortalCollectionConfirmPresenter;
use App\Support\GeoMaps;
use App\Support\PortalSession;
use App\Support\PortalSyncState;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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
        $coords = GeoMaps::fromInput($request->all());
        $result = $this->confirmation->confirmWithPin(
            $txn,
            (string) $request->input('pin'),
            'portal',
            is_string($lineUserId) ? $lineUserId : null,
            null,
            $coords !== null ? $coords['lat'] : null,
            $coords !== null ? $coords['lng'] : null,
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

        $hospital = $this->portalQuery->hospital($hospitalId);
        $shared = [
            'hospital' => $hospital,
            'transaction' => $row,
            'displayName' => session(PortalSession::KEY_DISPLAY_NAME),
            'allowedHospitalCount' => count(PortalSession::allowedHospitalIds()),
        ];

        if ($row->customer_confirmed_at === null) {
            return view('portal.transactions.receipt', $shared + [
                'imageUrl' => null,
                'downloadUrl' => null,
                'notReady' => true,
            ]);
        }

        $previewB64 = $this->receiptPreviewBase64($row);
        $hasImage = $previewB64 !== '';

        return view('portal.transactions.receipt', $shared + [
            'imageUrl' => $hasImage ? route('portal.transactions.receipt.image', $transaction) : null,
            'downloadUrl' => $hasImage ? route('portal.transactions.receipt.download', $transaction) : null,
        ]);
    }

    public function receiptImage(int $transaction): Response
    {
        return $this->receiptPngResponse($transaction, inline: true);
    }

    public function receiptDownload(int $transaction): Response
    {
        return $this->receiptPngResponse($transaction, inline: false);
    }

    private function receiptPngResponse(int $transaction, bool $inline): Response
    {
        $hospitalId = (int) PortalSession::hospitalId();
        PortalSession::assertHospitalAllowed($hospitalId);

        $row = $this->portalQuery->findForPortal($hospitalId, $transaction);
        abort_if(! $row || $row->customer_confirmed_at === null, 404);

        $binary = $this->receiptPreviewBinary($row);
        abort_if($binary === null, 404);

        $filename = 'receipt-'.preg_replace('/[^a-zA-Z0-9._-]+/', '-', $row->display_ref_no).'.png';
        $disposition = $inline
            ? 'inline; filename="'.$filename.'"'
            : 'attachment; filename="'.$filename.'"';

        return response($binary, 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => $disposition,
            'Cache-Control' => 'private, max-age=60',
        ]);
    }

    private function receiptPreviewBinary(Transaction $row): ?string
    {
        $previewB64 = $this->receiptPreviewBase64($row);
        if ($previewB64 === '') {
            return null;
        }

        $binary = base64_decode($previewB64, true);

        return $binary !== false ? $binary : null;
    }

    private function receiptPreviewBase64(Transaction $row): string
    {
        $txn = $this->docA5->resolveTransaction((string) ($row->ref_no ?? $row->id));
        if ($txn === null) {
            return '';
        }

        $manifest = $this->docA5->renderManifest($txn, 'receipt');
        foreach ($manifest as $item) {
            if (($item['DOC'] ?? '') === 'receipt' || isset($item['URL'])) {
                return (string) ($item['URL'] ?? '');
            }
        }

        return '';
    }
}
