<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\Reports\ReportsHubService;
use App\Services\Reports\TorChorDocumentService;
use App\Support\SchemaCache;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class TorChorDocumentController extends Controller
{
    public function __construct(
        private readonly TorChorDocumentService $documents,
        private readonly ReportsHubService $reportsHub,
    ) {}

    /** หน้ารายงาน: ค้นหารายการเพื่อพิมพ์เอกสาร ตช. */
    public function index(Request $request): View
    {
        $dateFrom = Carbon::parse($request->input('date_from', now()->subDays(7)->toDateString()))->toDateString();
        $dateTo = Carbon::parse($request->input('date_to', now()->toDateString()))->toDateString();
        if ($dateTo < $dateFrom) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }
        $q = trim((string) $request->input('q', ''));

        $query = Transaction::query()
            ->with(['hospital', 'driver', 'car'])
            ->where('inactive', 0)
            ->whereBetween('doc_date', [$dateFrom, $dateTo])
            ->orderByDesc('doc_date')
            ->orderByDesc('id');

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('ref_no', 'like', '%'.$q.'%');
                if (ctype_digit($q)) {
                    $w->orWhere('id', (int) $q);
                }
                if (SchemaCache::hasTable('tb_hospital')) {
                    $w->orWhereHas('hospital', function ($h) use ($q) {
                        $h->where('hospital_name', 'like', '%'.$q.'%');
                    });
                }
            });
        }

        $transactions = $query->limit(50)->get();

        return view('reports.tor-chor.index', [
            'transactions' => $transactions,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'q' => $q,
            'doc_meta' => TorChorDocumentService::DOC_META,
            'catalog' => $this->reportsHub->catalog(),
            'activeReportId' => $this->reportsHub->activeCatalogId(page: 'tor-chor'),
        ]);
    }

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
