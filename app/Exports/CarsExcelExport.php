<?php

namespace App\Exports;

use App\Enums\VehicleKind;
use App\Models\Car;
use App\Support\TransactionTables;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CarsExcelExport
{
    /**
     * @param  Collection<int, Car>  $cars
     */
    public function download(Collection $cars, string $filename = 'vehicles.xlsx'): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('รถเก็บขน');

        $headers = [
            'ลำดับ',
            'ID',
            'ป้ายทะเบียน',
            'สายงาน',
            'QR Code',
            'สถานะ',
        ];

        foreach ($headers as $col => $label) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($col + 1).'1', $label);
        }

        $headerRange = 'A1:F1';
        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '2563EB'],
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $row = 2;
        $index = 1;
        foreach ($cars as $car) {
            $sheet->fromArray([
                $index,
                $car->id,
                $car->car_no,
                $this->formatWorkRoutes($car),
                $car->qrcode ?? '',
                $this->formatStatus($car),
            ], null, 'A'.$row);
            $row++;
            $index++;
        }

        foreach (range('A', 'F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $sheet->freezePane('A2');
        if ($row > 2) {
            $sheet->setAutoFilter($headerRange.':F'.($row - 1));
        }

        return response()->streamDownload(
            static function () use ($spreadsheet) {
                $writer = new Xlsx($spreadsheet);
                $writer->save('php://output');
            },
            $filename,
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'max-age=0',
            ]
        );
    }

    public function buildFilteredQuery(Request $request): Builder
    {
        $query = Car::query()->excludingSentinel();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('car_no', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%")
                    ->orWhere('note', 'like', "%{$search}%")
                    ->orWhere('qrcode', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->active();
            } elseif ($request->status === 'inactive') {
                $query->inactive();
            } elseif ($request->status === 'maintenance') {
                $query->maintenance();
            }
        }

        if ($request->filled('vehicle_kind') && in_array((string) $request->vehicle_kind, VehicleKind::values(), true)) {
            $query->where('vehicle_kind', (string) $request->vehicle_kind);
        }

        if ($request->filled('factory')) {
            $tx = TransactionTables::allTransactions();
            $query->whereExists(function ($subQuery) use ($request, $tx) {
                $subQuery->select(DB::raw(1))
                    ->from($tx.' as tr')
                    ->whereColumn('tr.car_id', 'tb_car.id')
                    ->where('tr.factory_id', $request->factory)
                    ->whereNotNull('tr.time_out')
                    ->orderBy('tr.time_out', 'desc')
                    ->limit(1);
            });
        }

        return $query
            ->with(['parentZones' => function ($q) {
                $q->select('tb_parent_zone.id', 'tb_parent_zone.parent_zone_name', 'tb_parent_zone.parent_zone_code', 'tb_parent_zone.parent_id')
                    ->orderBy('tb_parent_zone.parent_zone_name');
            }])
            ->orderBy('car_no');
    }

    private function formatWorkRoutes(Car $car): string
    {
        return $car->parentZones
            ->sortBy(fn ($route) => $route->routeCodeLabel())
            ->map(fn ($route) => $route->routeCodeLabel())
            ->filter(fn ($label) => $label !== '—')
            ->unique()
            ->values()
            ->implode(', ');
    }

    private function formatStatus(Car $car): string
    {
        return match ((int) $car->inactive) {
            0 => 'ใช้งาน',
            1 => 'หยุดใช้งาน',
            2 => 'ซ่อมบำรุง',
            default => (string) $car->inactive,
        };
    }
}
