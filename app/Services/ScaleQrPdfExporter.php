<?php

namespace App\Services;

use App\Models\ParentZone;
use App\Models\Scale;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ScaleQrPdfExporter
{
    private const COLS = 4;

    private const ROWS = 6;

    private const PER_PAGE = self::COLS * self::ROWS;

    private const QR_MM = 32;

    private const MAX_SCALES = 500;

    /**
     * @return Collection<int, Scale>
     */
    public function scalesForPrint(int $routeId, ?int $hospitalId): Collection
    {
        $query = Scale::query()
            ->whereNotNull('qr_code')
            ->where('qr_code', '!=', '')
            ->with(['hospital:id,hospital_name,parent_zone_id']);

        if ($hospitalId !== null) {
            $query->where('hospital_id', $hospitalId);
        } else {
            $this->applyRouteFilter($query, $routeId);
        }

        return $query->orderBy('qr_code')->limit(self::MAX_SCALES + 1)->get();
    }

    /**
     * @param  array{route_label: string, hospital_label: string, printed_at: string}  $meta
     */
    public function downloadPdf(Collection $scales, array $meta): Response
    {
        if ($scales->isEmpty()) {
            abort(422, 'ไม่พบเครื่องชั่งที่มี QR Code ตามเงื่อนไขที่เลือก');
        }

        if ($scales->count() > self::MAX_SCALES) {
            abort(422, 'จำนวนเครื่องชั่งเกิน '.self::MAX_SCALES.' รายการ — กรุณาเลือกโรงพยาบาลเพื่อจำกัดขอบเขต');
        }

        $routeLabel = (string) ($meta['route_label'] ?? '—');

        $items = $scales->map(fn (Scale $scale) => [
            'display_code' => (string) $scale->qr_code,
            'subtitle' => trim($scale->brand_text.' '.$scale->model),
            'route_label' => $routeLabel,
            'qr_src' => $this->qrDataUri((string) $scale->qr_code),
        ])->values()->all();

        $pages = array_chunk($items, self::PER_PAGE);

        $meta['count'] = count($items);
        $meta['pages'] = count($pages);

        $filename = 'scale-qr-'.Str::slug($meta['route_label'] ?: 'route').'-'.now()->format('Ymd-His').'.pdf';

        $fontRegular = str_replace('\\', '/', storage_path('fonts/Sarabun-Regular.ttf'));
        $fontBold = str_replace('\\', '/', storage_path('fonts/Sarabun-Bold.ttf'));

        return Pdf::loadView('scales.pdf.qr-labels', [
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
            ->setOption('convert_entities', false)
            ->download($filename);
    }

    private function applyRouteFilter(Builder $query, int $routeId): void
    {
        $route = ParentZone::query()->active()->routes()->find($routeId);
        if (! $route) {
            $query->whereRaw('0 = 1');

            return;
        }

        $regionId = (int) $route->parent_id;
        $query->whereHas('hospital', function (Builder $hq) use ($routeId, $regionId) {
            $hq->where(function (Builder $h) use ($routeId, $regionId) {
                $h->where('parent_zone_id', $routeId);
                if ($regionId > 0) {
                    $h->orWhere('parent_zone_id', $regionId);
                }
            });
        });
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
