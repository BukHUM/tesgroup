<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\Factory;
use App\Models\Hospital;
use App\Models\ParentZone;
use App\Models\Transaction;
use App\Models\User;
use App\Models\WasteType;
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
        $filters = $this->normalizeFilters($request);

        $query = Transaction::query()
            ->with(['hospital', 'driver', 'car'])
            ->where('inactive', 0)
            ->whereBetween('doc_date', [$filters['date_from'], $filters['date_to']])
            ->orderByDesc('doc_date')
            ->orderByDesc('id');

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
            'filterOptions' => $this->filterOptions(),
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
    private function filterOptions(): array
    {
        $routes = ParentZone::query()->routes()->where('inactive', 0)->orderBy('parent_zone_code')->get();
        $hospitals = Hospital::query()->where('inactive', 0)->orderBy('hospital_name')->limit(2000)->get(['id', 'hospital_name', 'hospital_code']);
        $drivers = User::query()->where('inactive', 0)->orderBy('full_name')->limit(2000)->get(['id', 'full_name', 'uname']);
        $cars = Car::query()->where('inactive', 0)->orderBy('car_no')->get(['id', 'car_no']);

        return [
            'factories' => Factory::query()->where('inactive', 0)->orderBy('full_name')->get(['id', 'full_name', 'shot_name']),
            'wasteTypes' => WasteType::query()->where('inactive', 0)->orderBy('waste_name')->get(['id', 'waste_name']),
            'routesForDropdown' => $routes->map(fn ($r) => [
                'id' => $r->id,
                'label' => $r->routeListLabel(),
                'search' => trim(($r->parent_zone_code ?? '').' '.($r->parent_zone_name ?? '').' '.$r->routeListLabel()),
            ])->values()->all(),
            'hospitalsForDropdown' => $hospitals->map(fn ($h) => [
                'id' => $h->id,
                'label' => trim(($h->hospital_code ? $h->hospital_code.' — ' : '').($h->hospital_name ?? '')),
                'search' => trim(($h->hospital_code ?? '').' '.($h->hospital_name ?? '').' '.$h->id),
                'code' => $h->hospital_code,
            ])->values()->all(),
            'driversForDropdown' => $drivers->map(fn ($d) => [
                'id' => $d->id,
                'label' => $d->full_name ?: $d->uname,
                'search' => trim(($d->full_name ?? '').' '.($d->uname ?? '').' '.$d->id),
                'uname' => $d->uname,
            ])->values()->all(),
            'carsForDropdown' => $cars->map(fn ($c) => [
                'id' => $c->id,
                'label' => $c->car_no,
                'search' => trim(($c->car_no ?? '').' '.$c->id),
            ])->values()->all(),
        ];
    }
}
