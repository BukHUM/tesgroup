<?php

namespace App\Services;

use App\Models\Car;
use App\Models\ParentZone;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class CarQrPdfExporter
{
    private const COLS = 4;

    private const ROWS = 6;

    private const PER_PAGE = self::COLS * self::ROWS;

    private const QR_MM = 32;

    private const MAX_CARS = 500;

    /**
     * @return Collection<int, Car>
     */
    public function carsForPrint(int $routeId): Collection
    {
        return Car::query()
            ->excludingSentinel()
            ->whereNotNull('qrcode')
            ->where('qrcode', '!=', '')
            ->whereHas('parentZones', fn ($q) => $q->where('tb_parent_zone.id', $routeId))
            ->orderBy('car_no')
            ->limit(self::MAX_CARS + 1)
            ->get(['id', 'car_no', 'brand', 'model', 'qrcode']);
    }

    /**
     * @param  array{route_label: string, printed_at: string}  $meta
     */
    public function downloadPdf(Collection $cars, array $meta): Response
    {
        if ($cars->isEmpty()) {
            abort(422, 'ไม่พบรถเก็บขนที่มี QR Code ตามสายงานที่เลือก');
        }

        if ($cars->count() > self::MAX_CARS) {
            abort(422, 'จำนวนรถเกิน '.self::MAX_CARS.' คัน — กรุณาเลือกสายงานที่แคบลง');
        }

        $routeLabel = (string) ($meta['route_label'] ?? '—');

        $items = $cars->map(function (Car $car) use ($routeLabel) {
            $subtitle = trim(implode(' ', array_filter([
                (string) ($car->brand ?? ''),
                (string) ($car->model ?? ''),
            ])));

            return [
                'display_code' => (string) $car->qrcode,
                'subtitle' => $subtitle !== '' ? $car->car_no.' · '.$subtitle : (string) $car->car_no,
                'route_label' => $routeLabel,
                'qr_src' => $this->qrDataUri((string) $car->qrcode),
            ];
        })->values()->all();

        $pages = array_chunk($items, self::PER_PAGE);

        $meta['count'] = count($items);
        $meta['pages'] = count($pages);

        $filename = 'vehicle-qr-'.Str::slug($meta['route_label'] ?: 'route').'-'.now()->format('Ymd-His').'.pdf';

        $fontRegular = str_replace('\\', '/', storage_path('fonts/Sarabun-Regular.ttf'));
        $fontBold = str_replace('\\', '/', storage_path('fonts/Sarabun-Bold.ttf'));

        return Pdf::loadView('vehicles.pdf.qr-labels', [
            'pages' => $pages,
            'meta' => $meta,
            'cols' => self::COLS,
            'rows' => self::ROWS,
            'qrMm' => self::QR_MM,
            'fontRegular' => $fontRegular,
            'fontBold' => $fontBold,
            'logoSrc' => $this->companyLogoDataUri(),
        ])
            ->setPaper('a4', 'portrait')
            ->setOption('defaultFont', 'sarabun')
            ->setOption('defaultMediaType', 'print')
            ->setOption('convert_entities', false)
            ->download($filename);
    }

    public function routeForPrint(int $routeId): ?ParentZone
    {
        return ParentZone::query()->active()->routes()->with('parentZone:id,parent_zone_name')->find($routeId);
    }

    private function companyLogoDataUri(): ?string
    {
        $path = public_path('logo-landscape-white-background.jpg');
        if (! is_readable($path)) {
            return null;
        }

        return 'data:image/jpeg;base64,'.base64_encode((string) file_get_contents($path));
    }

    private function qrDataUri(string $payload): string
    {
        if (! extension_loaded('gd')) {
            throw new \RuntimeException('ต้องเปิดใช้งาน PHP extension gd เพื่อสร้าง QR Code');
        }

        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => true,
            'scale' => 6,
            'eccLevel' => EccLevel::M,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
        ]);

        return (string) (new QRCode($options))->render($payload);
    }
}
