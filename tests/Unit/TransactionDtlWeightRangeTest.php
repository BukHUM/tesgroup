<?php

namespace Tests\Unit;

use App\Models\TransactionDtl;
use App\Services\TransactionCollectionStatusService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TransactionDtlWeightRangeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::dropIfExists('tb_transaction_dtl');
        Schema::create('tb_transaction_dtl', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->unsignedSmallInteger('seq')->default(1);
            $table->unsignedInteger('waste_type_id')->default(0);
            $table->unsignedBigInteger('qr_id')->default(0);
            $table->decimal('tank_weight', 12, 2)->default(0);
            $table->decimal('waste_weight', 12, 2)->default(0);
            $table->decimal('tank_waste_weight', 12, 2)->default(0);
            $table->string('is_scan', 1)->nullable();
            $table->unsignedBigInteger('update_by')->nullable();
            $table->timestamps();
        });
    }

    #[Test]
    public function it_stores_tank_weight_of_1000_kg(): void
    {
        $detail = TransactionDtl::query()->create([
            'transaction_id' => 75896532,
            'inactive' => 0,
            'seq' => 1,
            'waste_type_id' => 1,
            'qr_id' => 0,
            'tank_weight' => 1000,
            'waste_weight' => 2000,
            'tank_waste_weight' => 3000,
            'is_scan' => 'N',
            'update_by' => 670412,
        ]);

        $detail->refresh();

        $this->assertSame(1000.0, (float) $detail->tank_weight);
        $this->assertSame(2000.0, (float) $detail->waste_weight);
        $this->assertSame(3000.0, (float) $detail->tank_waste_weight);
    }

    #[Test]
    public function it_rejects_weights_above_column_limit(): void
    {
        $service = (new \ReflectionClass(TransactionCollectionStatusService::class))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod(TransactionCollectionStatusService::class, 'assertWeightWithinColumnLimit');
        $method->setAccessible(true);

        $this->expectException(ValidationException::class);
        $method->invoke($service, TransactionDtl::WEIGHT_MAX_KG + 0.01, 0.0, TransactionDtl::WEIGHT_MAX_KG + 0.01, 0);
    }
}
