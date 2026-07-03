<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class UatMobilePdfExporter
{
    private const MAX_WORKERS = 3;

    private const MAX_CARS = 4;

    private const MAX_TANKS = 6;

    /**
     * @return array{
     *     exported_at: string,
     *     transaction: ?object,
     *     driver: ?object,
     *     car: ?object,
     *     workers: Collection,
     *     cars: Collection,
     *     tanks: Collection,
     *     factories: Collection,
     *     qr_sections: list<array{title: string, hint: string, items: list<array<string, string>>}>
     * }
     */
    public function collectTestData(): array
    {
        $openTransactions = DB::table('tb_transaction as t')
            ->join('tb_hospital as h', 'h.id', '=', 't.hospital_id')
            ->where('t.inactive', 0)
            ->whereNull('t.completed_at')
            ->whereDate('t.doc_date', '<=', now()->toDateString())
            ->select('t.id', 't.ref_no', 't.doc_date', 'h.hospital_name', 't.driver_id', 't.factory_id', 't.car_id')
            ->orderByDesc('t.doc_date')
            ->limit(5)
            ->get();

        $transaction = $openTransactions->first();
        $driverId = (int) ($transaction->driver_id ?? 0);
        $carId = (int) ($transaction->car_id ?? 0);

        $driver = $driverId > 0
            ? DB::table('tb_user')->where('id', $driverId)->first(['id', 'uname', 'full_name', 'qrcode'])
            : null;

        $car = $carId > 0
            ? DB::table('tb_car')->where('id', $carId)->first(['id', 'car_no', 'qrcode'])
            : null;

        $workers = DB::table('tb_user')
            ->where('inactive', 0)
            ->whereNotNull('qrcode')
            ->where('qrcode', '!=', '')
            ->when($driverId > 0, fn ($q) => $q->where('id', '!=', $driverId))
            ->orderBy('uname')
            ->limit(self::MAX_WORKERS)
            ->get(['id', 'uname', 'full_name', 'qrcode']);

        $carIds = $openTransactions->pluck('car_id')->filter()->unique()->values();
        $cars = DB::table('tb_car')
            ->where('inactive', 0)
            ->whereNotNull('qrcode')
            ->where('qrcode', '!=', '')
            ->when($carIds->isNotEmpty(), fn ($q) => $q->whereIn('id', $carIds))
            ->orderBy('car_no')
            ->limit(self::MAX_CARS)
            ->get(['id', 'car_no', 'qrcode']);

        if ($cars->isEmpty()) {
            $cars = DB::table('tb_car')
                ->where('inactive', 0)
                ->whereNotNull('qrcode')
                ->where('qrcode', '!=', '')
                ->orderBy('car_no')
                ->limit(self::MAX_CARS)
                ->get(['id', 'car_no', 'qrcode']);
        }

        $tanks = DB::table('tb_tank_qrcde')
            ->where('inactive', 0)
            ->whereNotNull('qrcode')
            ->where('qrcode', '!=', '')
            ->orderBy('id')
            ->limit(self::MAX_TANKS)
            ->get(['id', 'qrcode', 'tank_code', 'tank_weight']);

        $factories = DB::table('tb_factory')
            ->where('inactive', 0)
            ->select('id', 'full_name')
            ->orderBy('id')
            ->limit(5)
            ->get();

        $qrSections = $this->buildQrSections($driver, $workers, $cars, $tanks);

        return [
            'exported_at' => now()->format('Y-m-d H:i'),
            'transaction' => $transaction,
            'open_transactions' => $openTransactions,
            'driver' => $driver,
            'car' => $car,
            'workers' => $workers,
            'cars' => $cars,
            'tanks' => $tanks,
            'factories' => $factories,
            'qr_sections' => $qrSections,
        ];
    }

    public function saveToFile(string $outputPath): string
    {
        if (! extension_loaded('gd')) {
            throw new \RuntimeException('ต้องเปิดใช้งาน PHP extension gd เพื่อสร้าง QR Code');
        }

        $data = $this->collectTestData();
        $path = $this->resolveOutputPath($outputPath);

        $fontRegular = str_replace('\\', '/', storage_path('fonts/Sarabun-Regular.ttf'));
        $fontBold = str_replace('\\', '/', storage_path('fonts/Sarabun-Bold.ttf'));

        $pdf = Pdf::loadView('uat.pdf.test-kit', [
            'data' => $data,
            'fontRegular' => $fontRegular,
            'fontBold' => $fontBold,
            'logoSrc' => $this->companyLogoDataUri(),
        ])
            ->setPaper('a4', 'portrait')
            ->setOption('defaultFont', 'sarabun')
            ->setOption('convert_entities', false);

        $dir = dirname($path);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $pdf->save($path);

        return $path;
    }

    /**
     * @param  Collection<int, object>  $workers
     * @param  Collection<int, object>  $cars
     * @param  Collection<int, object>  $tanks
     * @return list<array{title: string, hint: string, items: list<array<string, string>>}>
     */
    private function buildQrSections(?object $driver, Collection $workers, Collection $cars, Collection $tanks): array
    {
        $sections = [];

        if ($driver && filled($driver->qrcode ?? null)) {
            $sections[] = [
                'title' => 'บัตรคนขับ (เช็คอินเช้า)',
                'hint' => 'Phase 2 — ปุ่มซ้าย สแกนบัตรคนขับ',
                'items' => [
                    $this->qrItem(
                        (string) $driver->qrcode,
                        (string) ($driver->full_name ?: $driver->uname),
                        (string) $driver->uname
                    ),
                ],
            ];
        }

        if ($workers->isNotEmpty()) {
            $sections[] = [
                'title' => 'บัตรพนักงานเก็บขน (ที่ รพ.)',
                'hint' => 'Phase 4 — สแกนทีมเก็บขน (คนละคน)',
                'items' => $workers->map(fn (object $u) => $this->qrItem(
                    (string) $u->qrcode,
                    (string) ($u->full_name ?: $u->uname),
                    (string) $u->uname
                ))->values()->all(),
            ];
        }

        if ($cars->isNotEmpty()) {
            $sections[] = [
                'title' => 'QR ทะเบียนรถเก็บขน',
                'hint' => 'Phase 2 — สแกนรถก่อนสแกนถังขึ้นรถ',
                'items' => $cars->map(fn (object $c) => $this->qrItem(
                    (string) $c->qrcode,
                    (string) $c->car_no,
                    'Car ID '.$c->id
                ))->values()->all(),
            ];
        }

        if ($tanks->isNotEmpty()) {
            $sections[] = [
                'title' => 'QR ถังขยะ',
                'hint' => 'Phase 2 ขึ้นรถ / Phase 5 ชั่งลงถัง — ใช้ถังคนละใบต่อรอบ',
                'items' => $tanks->map(fn (object $t) => $this->qrItem(
                    (string) $t->qrcode,
                    (string) ($t->tank_code ?: $t->qrcode),
                    filled($t->tank_weight) ? number_format((float) $t->tank_weight, 2).' kg (เปล่า)' : ''
                ))->values()->all(),
            ];
        }

        return $sections;
    }

    /**
     * @return array{display_code: string, title: string, subtitle: string, qr_src: string}
     */
    private function qrItem(string $payload, string $title, string $subtitle = ''): array
    {
        return [
            'display_code' => $payload,
            'title' => $title,
            'subtitle' => $subtitle,
            'qr_src' => $this->qrDataUri($payload),
        ];
    }

    private function resolveOutputPath(string $outputPath): string
    {
        $path = $outputPath;
        if (! str_starts_with($path, '/') && ! preg_match('/^[A-Za-z]:[\\\\\\/]/', $path)) {
            $path = base_path($path);
        }

        if (! str_ends_with(strtolower($path), '.pdf')) {
            $path .= '.pdf';
        }

        return $path;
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
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => true,
            'scale' => 8,
            'eccLevel' => EccLevel::M,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
        ]);

        return (string) (new QRCode($options))->render($payload);
    }
}
