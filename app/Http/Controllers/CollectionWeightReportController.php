<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\Factory;
use App\Models\Hospital;
use App\Models\ParentZone;
use App\Models\User;
use App\Models\WasteType;
use App\Services\Reports\CollectionWeightReportService;
use App\Services\Reports\ReportsHubService;
use App\Services\Reports\TankCountByLocationReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CollectionWeightReportController extends Controller
{
    public function __construct(
        private readonly CollectionWeightReportService $weightReport,
        private readonly TankCountByLocationReportService $tankCountReport,
        private readonly ReportsHubService $reportsHub,
    ) {}

    public function index(Request $request)
    {
        $report = (string) $request->input('report', 'weight');
        if (! in_array($report, ['weight', 'tank_count'], true)) {
            $report = 'weight';
        }

        $filterOptions = $this->filterOptions();
        $preparedByName = $this->preparedByName();
        $catalog = $this->reportsHub->catalog();

        if ($report === 'tank_count') {
            $result = $this->tankCountReport->build($request, paginate: true);
            $filters = $result['filters'];
            $activeReportId = $this->reportsHub->activeCatalogId($report);
        } else {
            $result = $this->weightReport->build($request, paginate: true);
            $filters = $result['filters'];
            $activeReportId = $this->reportsHub->activeCatalogId($report, $result['mode'] ?? 'summary');
        }

        return view('reports.collection-weights.index', [
            'report' => $report,
            'result' => $result,
            'filterOptions' => $filterOptions,
            'filters' => $filters,
            'preparedByName' => $preparedByName,
            'catalog' => $catalog,
            'activeReportId' => $activeReportId,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $report = (string) $request->input('report', 'weight');
        if ($report === 'tank_count') {
            $result = $this->tankCountReport->build($request);

            return $this->streamCsv(
                'tank-count-by-location.csv',
                ['ลำดับ', 'สาย(ถัง)', 'จำนวนถัง', 'ทะเบียนรถ / โรงพยาบาล / ศูนย์กำจัด', 'สาย(รพ.)'],
                $result['rows']->values()->map(function ($row, $i) {
                    return [
                        $i + 1,
                        $row->route_tank,
                        $row->tank_count,
                        $row->location_label,
                        $row->route_hospital,
                    ];
                })
            );
        }

        $filters = $this->weightReport->normalizeFilters($request);
        $mode = $filters['mode'];
        $lazy = $this->weightReport->lazyRows($request);

        if ($mode === CollectionWeightReportService::MODE_SUMMARY) {
            return $this->streamCsvLazy(
                'collection-weight-summary.csv',
                ['ลำดับ', 'สาย', 'รหัส รพ.', 'โรงพยาบาล', 'ประเภทมูลฝอย', 'นน.ถัง', 'นน.มูลฝอย', 'นน.ถัง+มูลฝอย', 'จำนวนรายการ'],
                $lazy,
                function ($row, $i) {
                    return [
                        $i + 1,
                        $row->route_code,
                        $row->hospital_code,
                        $row->hospital_name,
                        $row->waste_name,
                        number_format((float) $row->tank_weight, 2, '.', ''),
                        number_format((float) $row->waste_weight, 2, '.', ''),
                        number_format((float) $row->total_weight, 2, '.', ''),
                        $row->txn_count,
                    ];
                }
            );
        }

        $headers = ['ลำดับ', 'วันที่', 'เลขที่บันทึก', 'เอกสารอ้างอิง', 'นน.ถัง', 'นน.มูลฝอย', 'นน.ถัง+มูลฝอย', 'พนง.ขับรถ', 'หมายเหตุ'];

        return $this->streamCsvLazy(
            'collection-weight-detail.csv',
            $headers,
            $lazy,
            function ($row, $i) {
                $date = $row->doc_date ? Carbon::parse($row->doc_date)->format('d/m/Y') : '';

                return [
                    $i + 1,
                    $date,
                    $row->ref_no ?? $row->transaction_id ?? '',
                    $row->reference_doc ?? '',
                    number_format((float) $row->tank_weight, 2, '.', ''),
                    number_format((float) $row->waste_weight, 2, '.', ''),
                    number_format((float) $row->total_weight, 2, '.', ''),
                    $row->driver_name ?? '',
                    $row->note ?? ($row->waste_name ?? ''),
                ];
            }
        );
    }

    /** PDF ใบตรวจรับน้ำหนักมูลฝอย (A4 แนวตั้ง) */
    public function exportPdf(Request $request): Response
    {
        $filtersPreview = $this->weightReport->normalizeFilters($request->merge([
            'report' => 'weight',
            'mode' => CollectionWeightReportService::MODE_INSPECTION,
        ]));
        $span = Carbon::parse($filtersPreview['date_from'])->diffInDays(Carbon::parse($filtersPreview['date_to']));
        if ($span > CollectionWeightReportService::MAX_RANGE_DAYS_BROAD && $filtersPreview['route_id'] <= 0 && $filtersPreview['hospital_id'] <= 0) {
            abort(422, 'ช่วงวันที่สำหรับ PDF ต้องไม่เกิน '.CollectionWeightReportService::MAX_RANGE_DAYS_BROAD.' วัน หรือระบุสายงาน/โรงพยาบาล');
        }

        $result = $this->weightReport->build($request->merge([
            'report' => 'weight',
            'mode' => CollectionWeightReportService::MODE_INSPECTION,
        ]));

        $payload = [
            'rows' => $result['rows'],
            'totals' => $result['totals'],
            'filter_label' => $result['filter_label'],
            'prepared_by' => $this->preparedByName(),
            'printed_at' => now()->format('d/m/Y H:i'),
            'company_name' => config('app.company_name', 'บริษัท ไทยเอ็นไวรอนเม้นท์ ซีสเท็มส์ จำกัด'),
            'logoSrc' => $this->logoDataUri(),
            'fontRegular' => $this->fontPathRegular(),
            'fontBold' => $this->fontPathRegular(),
        ];

        $filename = sprintf(
            'weight-inspection-%s-%s.pdf',
            $result['filters']['date_from'],
            $result['filters']['date_to']
        );

        $pdf = Pdf::loadView('reports.collection-weights.inspection-pdf', $payload)
            ->setPaper('a4', 'portrait')
            ->setOption('defaultFont', 'thsarabun')
            ->setOption('convert_entities', false)
            ->setOption('isRemoteEnabled', false)
            ->setOption('isHtml5ParserEnabled', true);

        if ($request->boolean('inline')) {
            return $pdf->stream($filename);
        }

        return $pdf->download($filename);
    }

    private function preparedByName(): string
    {
        $user = auth()->user();
        if (! $user) {
            return '—';
        }

        $name = trim((string) ($user->full_name ?: $user->uname ?: ''));

        return $name !== '' ? $name : '—';
    }

    private function fontPathRegular(): string
    {
        $th = resource_path('fonts/THSarabunNew.ttf');
        if (is_readable($th)) {
            return str_replace('\\', '/', $th);
        }

        $stored = storage_path('fonts/thsarabun_normal_e915168e5127c79a8b21488eb9cb2609.ttf');
        if (is_readable($stored)) {
            return str_replace('\\', '/', $stored);
        }

        return str_replace('\\', '/', storage_path('fonts/Sarabun-Regular.ttf'));
    }

    private function logoDataUri(): ?string
    {
        $path = public_path('logo-removebg-preview.png');
        if (! is_readable($path)) {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode((string) file_get_contents($path));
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
            'routes' => $routes,
            'hospitals' => $hospitals,
            'factories' => Factory::query()->where('inactive', 0)->orderBy('full_name')->get(['id', 'full_name', 'shot_name']),
            'drivers' => $drivers,
            'cars' => $cars,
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

    /**
     * @param  iterable<int, array<int, scalar|null>>  $rows
     */
    private function streamCsv(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  callable(object, int): array<int, scalar|null>  $mapper
     */
    private function streamCsvLazy(string $filename, array $headers, iterable $rows, callable $mapper): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows, $mapper) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            $i = 0;
            foreach ($rows as $row) {
                fputcsv($out, $mapper($row, $i));
                $i++;
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
