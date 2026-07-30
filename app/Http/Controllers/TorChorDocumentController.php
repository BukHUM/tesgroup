<?php

namespace App\Http\Controllers;

use App\Services\Reports\TorChorDocumentService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TorChorDocumentController extends Controller
{
    public function __construct(
        private readonly TorChorDocumentService $documents,
    ) {}

    /** PDF ตช. ทั้ง 6 ฉบับ (ฉบับละ 1 หน้า) */
    public function pdfAll(Request $request, int $transaction): Response
    {
        $tx = $this->documents->resolveTransaction($transaction);
        if (! $tx) {
            abort(404, 'ไม่พบรายการเก็บขน');
        }

        if ($request->boolean('inline')) {
            return $this->documents->streamAllPdf($tx);
        }

        return $this->documents->downloadAllPdf($tx);
    }

    public function pdf(Request $request, int $transaction, string $doc): Response
    {
        if (! in_array($doc, TorChorDocumentService::docCodes(), true)) {
            abort(404);
        }

        $tx = $this->documents->resolveTransaction($transaction);
        if (! $tx) {
            abort(404, 'ไม่พบรายการเก็บขน');
        }

        if ($request->boolean('inline')) {
            return $this->documents->streamPdf($tx, $doc);
        }

        return $this->documents->downloadPdf($tx, $doc);
    }

    public function weightReceipt(Request $request, int $transaction): Response
    {
        $tx = $this->documents->resolveTransaction($transaction);
        if (! $tx) {
            abort(404, 'ไม่พบรายการเก็บขน');
        }

        return $this->documents->downloadWeightReceiptPdf($tx);
    }
}
