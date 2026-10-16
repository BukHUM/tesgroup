<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\Mobile\MobileReceiptThermalService;
use App\Services\Mobile\ThermalReceiptPngService;
use App\Services\Reports\ReportFilterOptionsService;
use App\Services\Reports\ReportsHubService;
use App\Services\Reports\TorChorDocumentService;
use App\Support\ReportPdfDisposition;
use App\Support\SchemaCache;
use App\Support\TransactionListStatus;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class TorChorDocumentController extends Controller
{
    public function __construct(
        private readonly TorChorDocumentService $documents,
        private readonly ReportsHubService $reportsHub,
        private readonly ThermalReceiptPngService $thermalReceipt,
    ) {}

    /** หน้ารายงาน: ค้นหารายการเพื่อพิมพ์เอกสาร ตช. */
    public function index(Request $request): View
    {
        $filters = $this->normalizeFilters($request);

        $query = Transaction::query()
            ->with(['hospital', 'driver', 'car'])
            ->where('inactive', 0)
            ->whereBetween('doc_date', [$filters['date_from'], $filters['date_to']])
            ->orderByDesc('doc_date')
            ->orderByDesc('id');

        TransactionListStatus::constrainEligibleForOperationalDocuments($query);

        if ($filters['route_id'] > 0) {
            $query->where('route_parent_zone_id', $filters['route_id']);
        }
        if ($filters['hospital_id'] > 0) {
            $query->where('hospital_id', $filters['hospital_id']);
        }
        if ($filters['factory_id'] > 0) {
            $query->where('factory_id', $filters['factory_id']);
        }
        if ($filters['driver_id'] > 0) {
            $query->where('driver_id', $filters['driver_id']);
        }
        if ($filters['car_id'] > 0) {
            $query->where('car_id', $filters['car_id']);
        }
        if ($filters['waste_type_id'] > 0) {
            $wtid = $filters['waste_type_id'];
            $query->where(function ($w) use ($wtid) {
                $w->where('waste_type_id', $wtid);
                if (SchemaCache::hasTable('tb_transaction_dtl') && SchemaCache::hasColumn('tb_transaction_dtl', 'waste_type_id')) {
                    $w->orWhereHas('details', function ($d) use ($wtid) {
                        $d->where('inactive', 0)->where('waste_type_id', $wtid);
                    });
                }
            });
        }
        if ($filters['record_no'] !== '') {
            $no = $filters['record_no'];
            $query->where(function ($w) use ($no) {
                $w->where('ref_no', $no);
                if (ctype_digit($no)) {
                    $w->orWhere('id', (int) $no);
                }
            });
        }

        $transactions = $query->limit(50)->get();

        return view('reports.tor-chor.index', [
            'transactions' => $transactions,
            'filters' => $filters,
            'filterOptions' => $this->filterOptions($request),
            'doc_meta' => TorChorDocumentService::DOC_META,
            'catalog' => $this->reportsHub->catalog(),
            'activeReportId' => $this->reportsHub->activeCatalogId(page: 'tor-chor'),
        ]);
    }

    /** PDF ตช. ทั้ง 6 ฉบับ (ฉบับละ 1 หน้า) — เปิดดูในเบราว์เซอร์เป็นค่าเริ่มต้น */
    public function pdfAll(Request $request, int $transaction): Response
    {
        $tx = $this->resolvePrintableTransaction($transaction);

        if (ReportPdfDisposition::wantsDownload($request)) {
            return $this->documents->downloadAllPdf($tx);
        }

        return $this->documents->streamAllPdf($tx);
    }

    public function pdf(Request $request, int $transaction, string $doc): Response
    {
        if (! in_array($doc, TorChorDocumentService::docCodes(), true)) {
            abort(404);
        }

        $tx = $this->resolvePrintableTransaction($transaction);

        if (ReportPdfDisposition::wantsDownload($request)) {
            return $this->documents->downloadPdf($tx, $doc);
        }

        return $this->documents->streamPdf($tx, $doc);
    }

    public function weightReceipt(Request $request, int $transaction): Response
    {
        $tx = $this->resolvePrintableTransaction($transaction);

        if (ReportPdfDisposition::wantsDownload($request)) {
            return $this->documents->downloadWeightReceiptPdf($tx);
        }

        return $this->documents->streamWeightReceiptPdf($tx);
    }

    /** หน้าพรีวิวสลิป thermal 58mm (รูปแบบเดียวกับแอปมือถือ) */
    public function thermalSlip(Request $request, int $transaction): View
    {
        $tx = $this->resolvePrintableTransaction($transaction);

        $variant = MobileReceiptThermalService::normalizeVariant($request->query('variant'));

        return view('transactions.thermal-slip', [
            'transaction' => $tx,
            'variant' => $variant,
            'imageUrl' => route('transactions.thermal-slip.image', [
                'transaction' => $tx->id,
                'variant' => $variant,
            ]),
            'downloadUrl' => route('transactions.thermal-slip.download', [
                'transaction' => $tx->id,
                'variant' => $variant,
            ]),
            'fullUrl' => route('transactions.thermal-slip', [
                'transaction' => $tx->id,
                'variant' => MobileReceiptThermalService::VARIANT_FULL,
            ]),
            'summaryUrl' => route('transactions.thermal-slip', [
                'transaction' => $tx->id,
                'variant' => MobileReceiptThermalService::VARIANT_SUMMARY,
            ]),
        ]);
    }

    public function thermalSlipImage(Request $request, int $transaction): Response
    {
        return $this->thermalSlipPngResponse($request, $transaction, inline: true);
    }

    public function thermalSlipDownload(Request $request, int $transaction): Response
    {
        return $this->thermalSlipPngResponse($request, $transaction, inline: false);
    }

    private function thermalSlipPngResponse(Request $request, int $transaction, bool $inline): Response
    {
        $tx = $this->resolvePrintableTransaction($transaction);

        $variant = MobileReceiptThermalService::normalizeVariant($request->query('variant'));
        $binary = $this->thermalReceipt->renderPngBinary($tx, $variant);
        if ($binary === null) {
            abort(503, 'สร้างภาพสลิปไม่ได้ — ตรวจ GD / ฟอนต์บนเซิร์ฟเวอร์');
        }

        $suffix = $variant === MobileReceiptThermalService::VARIANT_SUMMARY ? '-summary' : '-full';
        $filename = 'thermal-slip-'.preg_replace('/[^a-zA-Z0-9._-]+/', '-', $tx->display_ref_no).$suffix.'.png';
        $disposition = $inline
            ? 'inline; filename="'.$filename.'"'
            : 'attachment; filename="'.$filename.'"';

        return response($binary, 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => $disposition,
            'Cache-Control' => 'private, max-age=60',
        ]);
    }

    private function resolvePrintableTransaction(int $transaction): object
    {
        $tx = $this->documents->resolveTransaction($transaction);
        if (! $tx) {
            abort(404, 'ไม่พบรายการเก็บขน');
        }

        if (! TransactionListStatus::canPrintOperationalDocuments($tx)) {
            abort(403, 'พิมพ์เอกสารได้เมื่อเริ่มเดินทางและเช็คเอาท์จากหน้างานแล้ว');
        }

        return $tx;
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeFilters(Request $request): array
    {
        $defaultFrom = now()->subDays(7)->toDateString();
        $defaultTo = now()->toDateString();
        $dateFrom = Carbon::parse($request->input('date_from', $defaultFrom))->toDateString();
        $dateTo = Carbon::parse($request->input('date_to', $request->filled('date_from') ? $dateFrom : $defaultTo))->toDateString();
        if ($dateTo < $dateFrom) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        return [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'route_id' => (int) $request->input('route_id', 0),
            'hospital_id' => (int) $request->input('hospital_id', 0),
            'factory_id' => (int) $request->input('factory_id', 0),
            'driver_id' => (int) $request->input('driver_id', 0),
            'car_id' => (int) $request->input('car_id', 0),
            'waste_type_id' => (int) $request->input('waste_type_id', 0),
            'record_no' => trim((string) $request->input('record_no', '')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function filterOptions(Request $request): array
    {
        $filters = $this->normalizeFilters($request);

        return app(ReportFilterOptionsService::class)->options(
            $filters['date_from'],
            $filters['date_to'],
            (int) ($filters['route_id'] ?? 0),
        );
    }
}
