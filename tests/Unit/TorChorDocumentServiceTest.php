<?php

namespace Tests\Unit;

use App\Services\Reports\TorChorDocumentService;
use App\Support\ReportPdfFont;
use App\Support\SchemaCache;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TorChorDocumentServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        SchemaCache::reset();
        $this->createMinimalSchema();
        DB::table('tb_transaction')->insert([
            'id' => 55,
            'ref_no' => 'DOC55',
            'doc_date' => '2026-07-10',
            'inactive' => 0,
            'time_in' => '09:00:00',
            'time_out' => '09:30:00',
        ]);
        DB::table('tb_transaction_dtl')->insert([
            'transaction_id' => 55,
            'tank_weight' => 14,
            'waste_weight' => 50,
            'tank_waste_weight' => 64,
            'seq' => 1,
            'inactive' => 0,
        ]);
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('tb_transaction_worker');
        Schema::dropIfExists('tb_transaction_sign');
        Schema::dropIfExists('tb_transaction_dtl');
        Schema::dropIfExists('tb_user');
        Schema::dropIfExists('tb_transaction');
        SchemaCache::reset();
        parent::tearDown();
    }

    public function test_build_payload_and_pdf_download(): void
    {
        $service = new TorChorDocumentService;
        $tx = $service->resolveTransaction(55);
        $this->assertNotNull($tx);

        $payload = $service->buildPayload($tx, 'doc011');
        $this->assertSame('ตช.01/1', $payload['meta']['code']);
        $this->assertSame('ต้นฉบับสำหรับโรงพยาบาล(สีฟ้า)', $payload['meta']['copy_note']);
        $this->assertArrayNotHasKey('accent', $payload['meta']);
        $this->assertArrayNotHasKey('logoSrc', $payload);
        $this->assertCount(1, $payload['pages']);
        $this->assertEqualsWithDelta(50.0, (float) $payload['waste_weight'], 0.01);
        $this->assertEqualsWithDelta(64.0, (float) $payload['total_weight'], 0.01);
        $this->assertNotEmpty($payload['fontRegular']);
        $this->assertFileExists($payload['fontRegular']);
        $this->assertNotEmpty($payload['fontBold']);
        $this->assertFileExists($payload['fontBold']);
        $this->assertSame(ReportPdfFont::FAMILY, $payload['fontFamily']);
        $this->assertStringContainsString('THSarabunNew', $payload['fontRegular']);
        $this->assertSame($payload['fontRegular'], $payload['fontBold'], 'Bold ต้องเป็น TH Sarabun New ชุดเดียวกับ regular');
        $this->assertArrayHasKey('hos_sign_src', $payload);
        $this->assertArrayHasKey('tes_sign_src', $payload);
        $this->assertArrayHasKey('fac_sign_src', $payload);
        $this->assertNull($payload['hos_sign_src']);
        $this->assertStringContainsString('เอกสารกำกับการขนส่งมูลฝอยติดเชื้อ', $payload['meta']['title']);
        $this->assertStringContainsString('บริษัท', (string) $payload['company_name']);
        $this->assertStringNotContainsString('ห้างหุ้นส่วนจำกัด', (string) $payload['company_name']);

        $response = $service->downloadPdf($tx, 'doc011');
        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('pdf', strtolower((string) $response->headers->get('content-type')));
    }

    public function test_weight_receipt_pdf_is_a4_portrait_and_matches_sample_fields(): void
    {
        $service = new TorChorDocumentService;
        $tx = $service->resolveTransaction(55);
        $this->assertNotNull($tx);

        $payload = $service->buildPayload($tx, 'doc011');
        $this->assertArrayHasKey('staff_slots', $payload);
        $this->assertCount(6, $payload['staff_slots']);
        $this->assertArrayHasKey('contract_no', $payload);
        $this->assertArrayHasKey('contract_date', $payload);
        $this->assertSame(1, (int) $payload['detail_count']);

        $blade = file_get_contents(resource_path('views/reports/tor-chor/weight-receipt.blade.php'));
        $this->assertNotFalse($blade);
        $this->assertStringContainsString('size: A4 portrait', $blade);
        $this->assertStringContainsString('เจ้าหน้าที่บริษัทฯ ผู้รับผิดชอบ', $blade);
        $this->assertStringContainsString('ตามสัญญาจ้างเลขที่', $blade);
        $this->assertStringContainsString('คงเหลือน้ำหนักมูลฝอยติดเชื้อสุทธิ', $blade);
        $this->assertStringContainsString('เวลาเข้าโรงพยาบาล', $blade);

        $response = $service->downloadWeightReceiptPdf($tx);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('pdf', strtolower((string) $response->headers->get('content-type')));
        $this->assertStringContainsString('attachment', strtolower((string) $response->headers->get('content-disposition')));

        $preview = $service->streamWeightReceiptPdf($tx);
        $this->assertSame(200, $preview->getStatusCode());
        $this->assertStringContainsString('inline', strtolower((string) $preview->headers->get('content-disposition')));

        $pdf = Pdf::loadView('reports.tor-chor.weight-receipt', $payload)
            ->setPaper('a4', 'portrait')
            ->setOption('defaultFont', ReportPdfFont::FAMILY)
            ->setOption('isPhpEnabled', true);
        $pdf->output();
        $dom = $pdf->getDomPDF();
        $this->assertEqualsWithDelta(595.28, (float) $dom->getCanvas()->get_width(), 2.0); // A4 portrait width pt
        $this->assertEqualsWithDelta(841.89, (float) $dom->getCanvas()->get_height(), 2.0); // A4 portrait height pt
    }

    public function test_payload_includes_mobile_signature_images(): void
    {
        // 1x1 PNG
        $png = base64_encode(hex2bin(
            '89504e470d0a1a0a0000000d49484452000000010000000108060000001f15c489'
            .'0000000a49444154789a63000100000500010d0a2db40000000049454e44ae426082'
        ));

        DB::table('tb_transaction_sign')->insert([
            [
                'transaction_id' => 55,
                'sign_type' => 'hos',
                'sign_name' => 'เจ้าหน้าที่รพ.',
                'sign_image' => $png,
                'seq' => 1,
                'inactive' => 0,
            ],
            [
                'transaction_id' => 55,
                'sign_type' => 'tes',
                'sign_name' => 'พนักงาน TES',
                'sign_image' => $png,
                'seq' => 2,
                'inactive' => 0,
            ],
        ]);

        $service = new TorChorDocumentService;
        $tx = $service->resolveTransaction(55);
        $this->assertNotNull($tx);

        $payload = $service->buildPayload($tx, 'doc011');
        $this->assertSame('เจ้าหน้าที่รพ.', $payload['hos_confirm_name']);
        $this->assertSame('พนักงาน TES', $payload['tes_confirm_name']);
        $this->assertNotNull($payload['hos_sign_src']);
        $this->assertNotNull($payload['tes_sign_src']);
        $this->assertStringStartsWith('data:image/png;base64,', (string) $payload['hos_sign_src']);
        $this->assertSame(1, $service->pageCount($tx, 'doc011'));

        $response = $service->downloadPdf($tx, 'doc011');
        $this->assertSame(200, $response->getStatusCode());
    }

    public function test_download_all_six_copies(): void
    {
        $service = new TorChorDocumentService;
        $tx = $service->resolveTransaction(55);
        $this->assertNotNull($tx);

        $payload = $service->buildPayload($tx, null);
        $this->assertCount(6, $payload['pages']);
        $this->assertSame(
            ['ตช.01/1', 'ตช.01/2', 'ตช.02', 'ตช.03', 'ตช.04', 'ตช.05'],
            array_map(fn ($p) => $p['meta']['code'], $payload['pages'])
        );

        $this->assertSame(1, $service->pageCount($tx, 'doc011'), 'ฉบับเดียวต้องพอดี 1 หน้า');
        $this->assertSame(6, $service->pageCount($tx, null), 'ชุดครบต้องได้ 6 หน้า (ฉบับละ 1)');

        $response = $service->downloadAllPdf($tx);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('pdf', strtolower((string) $response->headers->get('content-type')));
    }

    public function test_resolve_transaction_without_legacy_worker_columns(): void
    {
        Schema::dropIfExists('tb_transaction_worker');
        Schema::dropIfExists('tb_user');
        Schema::dropIfExists('tb_transaction_sign');
        Schema::dropIfExists('tb_transaction_dtl');
        Schema::dropIfExists('tb_transaction');
        SchemaCache::reset();

        // Staging-like schema: worker_id1–5 already dropped.
        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->string('ref_no')->nullable();
            $table->date('doc_date')->nullable();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->string('time_in')->nullable();
            $table->string('time_out')->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });
        Schema::create('tb_transaction_dtl', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->decimal('tank_weight', 12, 2)->default(0);
            $table->decimal('waste_weight', 12, 2)->default(0);
            $table->decimal('tank_waste_weight', 12, 2)->default(0);
            $table->integer('seq')->default(1);
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });
        Schema::create('tb_transaction_sign', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->string('sign_type')->nullable();
            $table->string('sign_name')->nullable();
            $table->longText('sign_image')->nullable();
            $table->integer('seq')->default(1);
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });
        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('uname')->nullable();
            $table->string('full_name')->nullable();
            $table->string('phone')->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });
        Schema::create('tb_transaction_worker', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedBigInteger('user_id');
            $table->string('role', 20);
            $table->unsignedTinyInteger('seq')->default(1);
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });
        SchemaCache::reset();

        DB::table('tb_user')->insert([
            'id' => 9,
            'uname' => 'wrk01',
            'full_name' => 'คนงาน หนึ่ง',
            'phone' => '0810000001',
            'inactive' => 0,
        ]);
        DB::table('tb_transaction')->insert([
            'id' => 77,
            'ref_no' => 'TN-NO-LEGACY-WORKER',
            'doc_date' => '2026-10-16',
            'inactive' => 0,
            'time_in' => '07:22:00',
            'time_out' => '11:24:00',
        ]);
        DB::table('tb_transaction_dtl')->insert([
            'transaction_id' => 77,
            'tank_weight' => 10,
            'waste_weight' => 20,
            'tank_waste_weight' => 30,
            'seq' => 1,
            'inactive' => 0,
        ]);
        DB::table('tb_transaction_worker')->insert([
            'transaction_id' => 77,
            'user_id' => 9,
            'role' => 'worker',
            'seq' => 1,
            'inactive' => 0,
        ]);

        $service = new TorChorDocumentService;
        $tx = $service->resolveTransaction(77);
        $this->assertNotNull($tx);

        $payload = $service->buildPayload($tx, 'doc011');
        $this->assertSame(['คนงาน หนึ่ง'], $payload['workers']);
        $this->assertSame('0810000001', $payload['workers_phone']);
    }

    private function createMinimalSchema(): void
    {
        Schema::dropIfExists('tb_transaction_worker');
        Schema::dropIfExists('tb_transaction_sign');
        Schema::dropIfExists('tb_transaction_dtl');
        Schema::dropIfExists('tb_transaction');

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->string('ref_no')->nullable();
            $table->date('doc_date')->nullable();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->unsignedBigInteger('factory_id')->nullable();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->unsignedBigInteger('car_id')->nullable();
            $table->unsignedBigInteger('waste_type_id')->nullable();
            // No worker_id1–5 — matches post phase-7 schema.
            $table->string('time_in')->nullable();
            $table->string('time_out')->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });
        Schema::create('tb_transaction_dtl', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->decimal('tank_weight', 12, 2)->default(0);
            $table->decimal('waste_weight', 12, 2)->default(0);
            $table->decimal('tank_waste_weight', 12, 2)->default(0);
            $table->integer('seq')->default(1);
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });
        Schema::create('tb_transaction_sign', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->string('sign_type')->nullable();
            $table->string('sign_name')->nullable();
            $table->longText('sign_image')->nullable();
            $table->integer('seq')->default(1);
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });
        Schema::create('tb_transaction_worker', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedBigInteger('user_id');
            $table->string('role', 20);
            $table->unsignedTinyInteger('seq')->default(1);
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });
    }
}
