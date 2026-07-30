<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\Factory;
use App\Models\Hospital;
use App\Models\ParentZone;
use App\Models\User;
use App\Models\WasteType;
use App\Services\Reports\CollectionWeightReportService;
use App\Services\Reports\TankCountByLocationReportService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CollectionWeightReportController extends Controller
{
    public function __construct(
        private readonly CollectionWeightReportService $weightReport,
        private readonly TankCountByLocationReportService $tankCountReport,
    ) {}

    public function index(Request $request)
    {
        $report = (string) $request->input('report', 'weight');
        if (! in_array($report, ['weight', 'tank_count'], true)) {
            $report = 'weight';
        }

        $filterOptions = $this->filterOptions();

        if (! $request->has('date_from') && ! $request->has('run')) {
            return view('reports.collection-weights.index', [
                'report' => $report,
                'result' => null,
                'filterOptions' => $filterOptions,
                'filters' => $this->weightReport->normalizeFilters($request),
            ]);
        }

        if ($report === 'tank_count') {
            $result = $this->tankCountReport->build($request);
            $filters = $result['filters'];
        } else {
            $result = $this->weightReport->build($request);
            $filters = $result['filters'];
        }

        return view('reports.collection-weights.index', [
            'report' => $report,
            'result' => $result,
            'filterOptions' => $filterOptions,
            'filters' => $filters,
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

        $result = $this->weightReport->build($request);
        $mode = $result['mode'];

        if ($mode === CollectionWeightReportService::MODE_SUMMARY) {
            return $this->streamCsv(
                'collection-weight-summary.csv',
                ['ลำดับ', 'สาย', 'รหัส รพ.', 'โรงพยาบาล', 'ประเภทมูลฝอย', 'นน.ถัง', 'นน.มูลฝอย', 'นน.ถัง+มูลฝอย', 'จำนวนรายการ'],
                $result['rows']->values()->map(function ($row, $i) {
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
                })
            );
        }

        $headers = ['ลำดับ', 'วันที่', 'เลขที่บันทึก', 'เอกสารอ้างอิง', 'นน.ถัง', 'นน.มูลฝอย', 'นน.ถัง+มูลฝอย', 'พนง.ขับรถ', 'หมายเหตุ'];

        return $this->streamCsv(
            'collection-weight-detail.csv',
            $headers,
            $result['rows']->values()->map(function ($row, $i) {
                $date = $row->doc_date ? \Carbon\Carbon::parse($row->doc_date)->format('d/m/Y') : '';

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
            })
        );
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
}
