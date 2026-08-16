<?php

namespace App\Services;

use App\Models\Department;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class UserQrPdfExporter
{
    private const COLS = 4;

    private const ROWS = 6;

    private const PER_PAGE = self::COLS * self::ROWS;

    private const QR_MM = 32;

    private const MAX_USERS = 500;

    /**
     * @return Collection<int, User>
     */
    public function usersForPrint(?string $departmentId, bool $mobileLoginOnly = true, string $status = 'active'): Collection
    {
        $query = User::query()
            ->whereNotNull('qrcode')
            ->where('qrcode', '!=', '')
            ->with(['departments', 'roles']);

        if ($status === 'active') {
            $query->where('inactive', 0);
        } elseif ($status === 'inactive') {
            $query->where('inactive', 1);
        }
        // status === 'all' → ไม่กรอง inactive

        if ($departmentId !== null && $departmentId !== '') {
            $query->where(function (Builder $q) use ($departmentId) {
                $q->where('user_level', $departmentId)
                    ->orWhereHas('departments', function (Builder $q2) use ($departmentId) {
                        $q2->where('tb_department.dep_id', $departmentId);
                    });
            });
        }

        if ($mobileLoginOnly) {
            $query->whereHas('roles', function (Builder $q) {
                $q->where('inactive', 0)
                    ->where(function (Builder $rq) {
                        $rq->where('allow_mobile_login', true)
                            ->orWhereNull('allow_mobile_login');
                    });
            });
        }

        return $query->orderBy('uname')->limit(self::MAX_USERS + 1)->get();
    }

    /**
     * @param  array{department_label: string, printed_at: string, filter_label?: string}  $meta
     */
    public function downloadPdf(Collection $users, array $meta): Response
    {
        if ($users->isEmpty()) {
            abort(422, 'ไม่พบพนักงานที่มี QR Code ตามเงื่อนไขที่เลือก');
        }

        if ($users->count() > self::MAX_USERS) {
            abort(422, 'จำนวนพนักงานเกิน '.self::MAX_USERS.' รายการ — กรุณาเลือกแผนกเพื่อจำกัดขอบเขต');
        }

        $items = $users->map(function (User $user) {
            $name = trim((string) ($user->full_name ?: $user->uname));

            return [
                'display_code' => (string) $user->qrcode,
                'subtitle' => $name !== '' ? $name : null,
                'qr_src' => $this->qrDataUri((string) $user->qrcode),
            ];
        })->values()->all();

        $pages = array_chunk($items, self::PER_PAGE);

        $meta['count'] = count($items);
        $meta['pages'] = count($pages);

        $filename = 'employee-qr-'.Str::slug((string) ($meta['department_label'] ?? 'all')).'-'.now()->format('Ymd-His').'.pdf';

        $fontRegular = str_replace('\\', '/', storage_path('fonts/Sarabun-Regular.ttf'));
        $fontBold = str_replace('\\', '/', storage_path('fonts/Sarabun-Bold.ttf'));

        return Pdf::loadView('users.pdf.qr-labels', [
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

    public function departmentLabel(?string $departmentId): string
    {
        if ($departmentId === null || $departmentId === '') {
            return 'ทุกแผนก/ตำแหน่ง';
        }

        $dep = Department::query()->where('dep_id', $departmentId)->first();

        return $dep
            ? $dep->dep_id.' - '.$dep->dep_name
            : $departmentId;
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
