<?php

namespace Tests\Unit;

use App\Models\Transaction;
use App\Services\Reports\TorChorDocumentService;
use App\Support\SchemaCache;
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
        Schema::dropIfExists('tb_transaction_sign');
        Schema::dropIfExists('tb_transaction_dtl');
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
        $this->assertCount(1, $payload['pages']);
        $this->assertEqualsWithDelta(50.0, (float) $payload['waste_weight'], 0.01);
        $this->assertEqualsWithDelta(64.0, (float) $payload['total_weight'], 0.01);
        $this->assertNotEmpty($payload['fontRegular']);
        $this->assertFileExists($payload['fontRegular']);
        $this->assertSame($payload['fontRegular'], $payload['fontBold'], 'Bold ต้องเป็น TH Sarabun New ชุดเดียวกับ regular');
        $this->assertArrayHasKey('hos_confirm_method', $payload);
        $this->assertArrayHasKey('tes_confirm_method', $payload);
        $this->assertArrayHasKey('fac_confirm_method', $payload);
        $this->assertStringContainsString('เอกสารกำกับการขนส่งมูลฝอยติดเชื้อ', $payload['meta']['title']);

        $response = $service->downloadPdf($tx, 'doc011');
        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('pdf', strtolower((string) $response->headers->get('content-type')));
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

        $response = $service->downloadAllPdf($tx);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('pdf', strtolower((string) $response->headers->get('content-type')));
    }

    private function createMinimalSchema(): void
    {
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
            $table->unsignedBigInteger('worker_id1')->nullable();
            $table->unsignedBigInteger('worker_id2')->nullable();
            $table->unsignedBigInteger('worker_id3')->nullable();
            $table->unsignedBigInteger('worker_id4')->nullable();
            $table->unsignedBigInteger('worker_id5')->nullable();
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
    }
}
