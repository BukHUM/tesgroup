<?php

namespace App\Services\Reports;

use App\Models\FactoryVisit;
use App\Models\Transaction;
use App\Models\TransactionArchive;
use App\Models\TransactionCustomerConfirmation;
use App\Models\User;
use App\Support\SchemaCache;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfWrapper;
use Carbon\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * เอกสาร ตช.01–05 และใบตรวจรับน้ำหนักรายถัง — ข้อมูลชุดเดียวหลายสำเนา (ฉบับละ 1 หน้า)
 *
 * ไม่ใช้ลายเซ็นภาพ: แสดงหลักฐานยืนยันดิจิทัล (ชื่อ + ช่องทาง + วันเวลา)
 * ไม่พิมพ์ตัวเลข PIN จริง (ความปลอดภัย)
 */
class TorChorDocumentService
{
    /**
     * @var array<string, array{title: string, copy_note: string, code: string, accent: string}>
     */
    public const DOC_META = [
        'doc011' => [
            'title' => 'เอกสารกำกับการขนส่งมูลฝอยติดเชื้อ ตช.01/1',
            'copy_note' => 'ต้นฉบับสำหรับโรงพยาบาล (สีฟ้า)',
            'code' => 'ตช.01/1',
            'accent' => 'accent-blue',
        ],
        'doc012' => [
            'title' => 'เอกสารกำกับการขนส่งมูลฝอยติดเชื้อ ตช.01/2',
            'copy_note' => 'สำเนาส่งกลับโรงพยาบาล',
            'code' => 'ตช.01/2',
            'accent' => 'accent-plain',
        ],
        'doc02' => [
            'title' => 'เอกสารกำกับการขนส่งมูลฝอยติดเชื้อ ตช.02',
            'copy_note' => 'สำหรับผู้ส่งมูลฝอยติดเชื้อเก็บเป็นหลักฐาน (สีเหลือง)',
            'code' => 'ตช.02',
            'accent' => 'accent-yellow',
        ],
        'doc03' => [
            'title' => 'เอกสารกำกับการขนส่งมูลฝอยติดเชื้อ ตช.03',
            'copy_note' => 'สำหรับผู้กำจัดมูลฝอยติดเชื้อเก็บเป็นหลักฐาน (สีชมพู)',
            'code' => 'ตช.03',
            'accent' => 'accent-pink',
        ],
        'doc04' => [
            'title' => 'เอกสารกำกับการขนส่งมูลฝอยติดเชื้อ ตช.04',
            'copy_note' => 'ส่งองค์กรปกครองส่วนท้องถิ่นที่โรงพยาบาลตั้งอยู่',
            'code' => 'ตช.04',
            'accent' => 'accent-green',
        ],
        'doc05' => [
            'title' => 'เอกสารกำกับการขนส่งมูลฝอยติดเชื้อ ตช.05',
            'copy_note' => 'ส่งองค์กรปกครองส่วนท้องถิ่นที่สถานที่กำจัดมูลฝอยติดเชื้อตั้งอยู่',
            'code' => 'ตช.05',
            'accent' => 'accent-teal',
        ],
    ];

    public function resolveTransaction(int|string $idOrRef): ?Transaction
    {
        $with = [
            'hospital',
            'factory',
            'wasteType',
            'car',
            'driver',
            'worker1',
            'worker2',
            'worker3',
            'worker4',
            'worker5',
            'details' => static fn ($q) => $q->where('inactive', 0)->orderBy('seq'),
            'signatures' => static fn ($q) => $q->where('inactive', 0)->orderBy('seq'),
        ];

        if (is_numeric($idOrRef)) {
            $tx = Transaction::with($with)->where('inactive', 0)->find((int) $idOrRef);
            if ($tx) {
                return $tx;
            }
            if (class_exists(TransactionArchive::class)) {
                $arch = TransactionArchive::with($with)->where('inactive', 0)->find((int) $idOrRef);
                if ($arch instanceof Transaction) {
                    return $arch;
                }
            }
        }

        return Transaction::with($with)
            ->where('inactive', 0)
            ->where('ref_no', (string) $idOrRef)
            ->first();
    }

    /**
     * @return array<string, mixed>
     */
    public function buildPayload(Transaction $tx, ?string $docCode = null): array
    {
        $details = $tx->relationLoaded('details')
            ? $tx->details
            : $tx->details()->where('inactive', 0)->orderBy('seq')->get();

        $tankWeight = round((float) $details->sum('tank_weight'), 2);
        $wasteWeight = round((float) $details->sum('waste_weight'), 2);
        $totalWeight = round((float) $details->sum(function ($d) {
            $tw = (float) ($d->tank_waste_weight ?? 0);
            if ($tw > 0) {
                return $tw;
            }

            return (float) $d->tank_weight + (float) $d->waste_weight;
        }), 2);

        $workerUsers = collect([
            $tx->worker1,
            $tx->worker2,
            $tx->worker3,
            $tx->worker4,
            $tx->worker5,
        ])->filter();
        $workers = $workerUsers->map(fn ($u) => $u->full_name ?: $u->uname)->values()->all();
        $workersPhone = $workerUsers
            ->map(fn ($u) => trim((string) ($u->phone ?? '')))
            ->filter()
            ->unique()
            ->implode(', ');

        $signs = $tx->relationLoaded('signatures')
            ? $tx->signatures
            : $tx->signatures()->where('inactive', 0)->orderBy('seq')->get();

        $signHos = $signs->first(fn ($s) => strtolower((string) $s->sign_type) === 'hos');
        $signTes = $signs->first(fn ($s) => strtolower((string) $s->sign_type) === 'tes');
        $signFac = $signs->first(fn ($s) => strtolower((string) $s->sign_type) === 'fac');

        $visit = $this->findFactoryVisit($tx);
        $confirm = $this->resolveCustomerConfirmation($tx);

        $hosName = $confirm['name']
            ?: ($signHos?->sign_name ?: null);
        $tesName = $signTes?->sign_name ?: ($tx->driver?->full_name ?? $tx->driver?->uname);
        $facName = $signFac?->sign_name;
        if (! $facName && $visit && $visit->approved_by) {
            $facUser = User::query()->find($visit->approved_by);
            $facName = $facUser?->full_name ?: $facUser?->uname;
        }

        $codes = $docCode !== null && isset(self::DOC_META[$docCode])
            ? [$docCode]
            : self::docCodes();

        $pages = [];
        foreach ($codes as $code) {
            $pages[] = [
                'doc_code' => $code,
                'meta' => self::DOC_META[$code],
            ];
        }

        $companyAddress = config('app.company_address', '');

        return [
            'pages' => $pages,
            'doc_code' => $docCode,
            'meta' => $docCode && isset(self::DOC_META[$docCode])
                ? self::DOC_META[$docCode]
                : self::DOC_META['doc011'],
            'transaction' => $tx,
            'doc_no' => $tx->display_ref_no ?? ($tx->ref_no ?: (string) $tx->id),
            'doc_date' => $tx->doc_date ? Carbon::parse($tx->doc_date)->format('d/m/Y') : '—',
            'time_in' => $this->formatTime($tx->time_in),
            'time_out' => $this->formatTime($tx->time_out),
            'hospital_name' => $tx->hospital?->hospital_name ?? '—',
            'hospital_address' => $tx->hospital?->address ?? '',
            'factory_name' => $tx->factory?->full_name ?? $tx->factory?->shot_name ?? '—',
            'factory_address' => $tx->factory?->address ?? '',
            'factory_phone' => $tx->factory?->phone ?? '',
            'car_no' => $tx->car?->car_no ?? '—',
            'driver_name' => $tx->driver?->full_name ?? $tx->driver?->uname ?? '—',
            'driver_phone' => $tx->driver?->phone ?? '',
            'workers' => $workers,
            'workers_phone' => $workersPhone,
            'waste_name' => $tx->wasteType?->waste_name ?? 'มูลฝอยติดเชื้อ',
            'tank_weight' => $tankWeight,
            'waste_weight' => $wasteWeight,
            'total_weight' => $totalWeight > 0 ? $totalWeight : $wasteWeight,
            'details' => $details,
            // Digital confirmation (แทนลายเซ็น) — ไม่มี PIN ดิบ
            'hos_confirm_name' => $hosName ?: '—',
            'hos_confirm_method' => $confirm['method_label'],
            'hos_confirm_at' => $confirm['at_label'],
            'tes_confirm_name' => $tesName ?: '—',
            'tes_confirm_method' => 'ยืนยันในระบบ (พนักงานเก็บขน)',
            'tes_confirm_at' => $tx->time_out
                ? $this->formatTime($tx->time_out).($tx->doc_date ? ' '.$this->formatDate($tx->doc_date) : '')
                : ($confirm['at_label'] !== '—' ? $confirm['at_label'] : '—'),
            'fac_confirm_name' => $facName ?: '—',
            'fac_confirm_method' => $visit && $visit->approved_at
                ? 'อนุมัติในระบบ (ศูนย์กำจัด)'
                : 'รอรับมอบที่ศูนย์',
            'fac_confirm_at' => $visit && $visit->approved_at
                ? Carbon::parse($visit->approved_at)->format('d/m/Y H:i')
                : '—',
            'visit' => $visit,
            'visit_net' => $visit ? round((float) ($visit->net_weight_kg ?? 0), 2) : $wasteWeight,
            'visit_date' => $visit && $visit->approved_at
                ? Carbon::parse($visit->approved_at)->format('d/m/Y')
                : ($visit && $visit->visit_date ? Carbon::parse($visit->visit_date)->format('d/m/Y') : ''),
            'company_name' => config('app.company_name', 'ห้างหุ้นส่วนจำกัด ไทยเอ็นไวรอนเม้นท์ ซิสเท็มส์'),
            'company_phone' => config('app.company_phone', '02-817-5950-2'),
            'company_address' => $companyAddress,
            'logoSrc' => $this->logoDataUri(),
            'fontRegular' => $this->fontPathRegular(),
            'fontBold' => $this->fontPathBold(),
        ];
    }

    public function downloadAllPdf(Transaction $tx): Response
    {
        $payload = $this->buildPayload($tx, null);
        $pdf = $this->makePdf($payload);
        $filename = sprintf('tor-chor-all-%s.pdf', $payload['doc_no']);

        return $pdf->download($filename);
    }

    public function streamAllPdf(Transaction $tx): Response
    {
        $payload = $this->buildPayload($tx, null);

        return $this->makePdf($payload)
            ->stream(sprintf('tor-chor-all-%s.pdf', $payload['doc_no']));
    }

    public function downloadPdf(Transaction $tx, string $docCode): Response
    {
        if (! isset(self::DOC_META[$docCode])) {
            abort(404, 'ไม่พบรหัสเอกสาร');
        }

        $payload = $this->buildPayload($tx, $docCode);
        $pdf = $this->makePdf($payload);
        $filename = sprintf('tor-chor-%s-%s.pdf', $docCode, $payload['doc_no']);

        return $pdf->download($filename);
    }

    public function streamPdf(Transaction $tx, string $docCode): Response
    {
        if (! isset(self::DOC_META[$docCode])) {
            abort(404, 'ไม่พบรหัสเอกสาร');
        }

        $payload = $this->buildPayload($tx, $docCode);

        return $this->makePdf($payload)
            ->stream(sprintf('tor-chor-%s-%s.pdf', $docCode, $payload['doc_no']));
    }

    public function downloadWeightReceiptPdf(Transaction $tx): Response
    {
        $payload = $this->buildPayload($tx, 'doc011');
        $pdf = Pdf::loadView('reports.tor-chor.weight-receipt', $payload)
            ->setPaper('a4', 'portrait')
            ->setOption('defaultFont', 'thsarabun')
            ->setOption('convert_entities', false);

        $filename = sprintf('weight-receipt-%s.pdf', $payload['doc_no']);

        return $pdf->download($filename);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function makePdf(array $payload): DomPdfWrapper
    {
        return Pdf::loadView('reports.tor-chor.document', $payload)
            ->setPaper('a4', 'portrait')
            ->setOption('defaultFont', 'thsarabun')
            ->setOption('convert_entities', false)
            ->setOption('isRemoteEnabled', false)
            ->setOption('isHtml5ParserEnabled', true);
    }

    /**
     * @return array{name: ?string, method_label: string, at_label: string}
     */
    private function resolveCustomerConfirmation(Transaction $tx): array
    {
        $empty = [
            'name' => null,
            'method_label' => 'ยังไม่ยืนยันในระบบ',
            'at_label' => '—',
        ];

        if (! SchemaCache::hasTable('tb_transaction_customer_confirmation')) {
            $via = strtolower((string) ($tx->customer_confirmed_via ?? ''));
            if ($tx->customer_confirmed_at) {
                return [
                    'name' => null,
                    'method_label' => $this->viaLabel($via),
                    'at_label' => Carbon::parse($tx->customer_confirmed_at)->format('d/m/Y H:i'),
                ];
            }

            return $empty;
        }

        $confirmation = TransactionCustomerConfirmation::query()
            ->where('transaction_id', $tx->id)
            ->first();

        if ($confirmation === null || ! $confirmation->isConfirmed()) {
            if ($tx->customer_confirmed_at) {
                return [
                    'name' => null,
                    'method_label' => $this->viaLabel((string) ($tx->customer_confirmed_via ?? '')),
                    'at_label' => Carbon::parse($tx->customer_confirmed_at)->format('d/m/Y H:i'),
                ];
            }

            return $empty;
        }

        $name = null;
        if ($confirmation->confirmed_by_user_id) {
            $user = User::query()->find($confirmation->confirmed_by_user_id);
            $name = $user?->full_name ?: $user?->uname;
        }

        $via = (string) ($confirmation->confirmed_via ?: $tx->customer_confirmed_via ?: '');

        return [
            'name' => $name,
            'method_label' => $this->viaLabel($via),
            'at_label' => $confirmation->confirmed_at
                ? $confirmation->confirmed_at->format('d/m/Y H:i')
                : '—',
        ];
    }

    private function viaLabel(string $via): string
    {
        $via = strtolower(trim($via));

        return match (true) {
            in_array($via, ['pin', 'mobile', 'app', 'field'], true) => 'ยืนยันด้วย PIN ลูกค้า (หน้างาน)',
            in_array($via, ['portal', 'web'], true) => 'ยืนยันผ่านพอร์ทัลลูกค้า',
            in_array($via, ['line', 'line_oa'], true) => 'ยืนยันผ่าน LINE',
            $via !== '' => 'ยืนยันในระบบ ('.$via.')',
            default => 'ยืนยันด้วย PIN / ระบบลูกค้า',
        };
    }

    /** ใช้ TH Sarabun New เท่านั้น — ไม่ผสม Sarabun (Google) เพราะสระซ้อน */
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

    /** Bold ใช้ไฟล์เดียวกัน (THSarabunNew ไม่มี Bold ในโปรเจกต์) — เลี่ยงสระซ้อนจากฟอนต์คนละชุด */
    private function fontPathBold(): string
    {
        return $this->fontPathRegular();
    }

    private function logoDataUri(): ?string
    {
        $path = public_path('logo-removebg-preview.png');
        if (! is_readable($path)) {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode((string) file_get_contents($path));
    }

    private function findFactoryVisit(Transaction $tx): ?FactoryVisit
    {
        if (! SchemaCache::hasTable('tb_factory_visit') || ! SchemaCache::hasTable('tb_factory_visit_transaction')) {
            return null;
        }

        return FactoryVisit::query()
            ->where('inactive', 0)
            ->whereHas('transactions', fn ($q) => $q->where('tb_transaction.id', $tx->id))
            ->orderByDesc('id')
            ->first();
    }

    private function formatTime(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }
        $s = (string) $value;
        if (preg_match('/^(\d{1,2}:\d{2})/', $s, $m)) {
            return $m[1];
        }

        try {
            return Carbon::parse($s)->format('H:i');
        } catch (\Throwable) {
            return $s;
        }
    }

    private function formatDate(mixed $value): string
    {
        try {
            return Carbon::parse($value)->format('d/m/Y');
        } catch (\Throwable) {
            return '—';
        }
    }

    /**
     * @return list<string>
     */
    public static function docCodes(): array
    {
        return array_keys(self::DOC_META);
    }
}
