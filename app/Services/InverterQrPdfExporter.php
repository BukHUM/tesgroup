<?php

namespace App\Services;

use App\Models\Inverter;
use App\Services\EquipmentWorkRouteService;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class InverterQrPdfExporter
{
    private const COLS = 4;

    private const ROWS = 6;

    private const PER_PAGE = self::COLS * self::ROWS;

    private const QR_MM = 32;

    private const MAX_INVERTERS = 500;

    /**
     * @return Collection<int, Inverter>
     */
    public function invertersForPrint(?int $routeId, ?int $hospitalId, bool $unassignedOnly = false): Collection
    {
        $query = Inverter::query()
            ->whereNotNull('qr_code')
            ->where('qr_code', '!=', '')
            ->with(['hospital:id,hospital_name,parent_zone_id']);

        app(EquipmentWorkRouteService::class)->applyQrPrintScope(
            $query,
            $routeId,
            $hospitalId,
            $unassignedOnly,
        );

        return $query->orderBy('qr_code')->limit(self::MAX_INVERTERS + 1)->get();
    }

    /**
     * @param  array{route_label: string, hospital_label: string, printed_at: string}  $meta
     */
    public function downloadPdf(Collection $inverters, array $meta): Response
    {
        if ($inverters->isEmpty()) {
            abort(422, 'ไม่พบเครื่องแปลงไฟที่มี QR Code ตามเงื่อนไขที่เลือก');
        }

        if ($inverters->count() > self::MAX_INVERTERS) {
            abort(422, 'จำนวนเครื่องแปลงไฟเกิน '.self::MAX_INVERTERS.' รายการ — กรุณาเลือกโรงพยาบาลเพื่อจำกัดขอบเขต');
        }

        $routeLabel = (string) ($meta['route_label'] ?? '—');

        $items = $inverters->map(fn (Inverter $inverter) => [
            'display_code' => (string) $inverter->qr_code,
            'subtitle' => trim($inverter->brand_text.' '.$inverter->model),
            'route_label' => $routeLabel,
            'qr_src' => $this->qrDataUri((string) $inverter->qr_code),
        ])->values()->all();

        $pages = array_chunk($items, self::PER_PAGE);

        $meta['count'] = count($items);
        $meta['pages'] = count($pages);

        $filename = 'inverter-qr-'.Str::slug($meta['route_label'] ?: 'route').'-'.now()->format('Ymd-His').'.pdf';

        $fontRegular = str_replace('\\', '/', storage_path('fonts/Sarabun-Regular.ttf'));
        $fontBold = str_replace('\\', '/', storage_path('fonts/Sarabun-Bold.ttf'));

        return Pdf::loadView('inverters.pdf.qr-labels', [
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
