<?php

namespace Tests\Unit;

use App\Models\Transaction;
use App\Services\Mobile\TransactionCollectionPhotoService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TransactionCollectionPhotoServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_transaction_collection_photo');
        Schema::dropIfExists('tb_transaction');

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->string('tankcar', 1)->default('N');
            $table->timestamps();
        });

        Schema::create('tb_transaction_collection_photo', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->string('kind', 20)->default('evidence');
            $table->string('storage_path')->nullable();
            $table->unsignedBigInteger('taken_by')->nullable();
            $table->timestamp('taken_at')->nullable();
            $table->string('latitude', 25)->nullable();
            $table->string('longitude', 25)->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });

        Storage::fake('public');
    }

    public function test_min_one_max_five_photos(): void
    {
        $id = (int) DB::table('tb_transaction')->insertGetId([
            'tankcar' => 'N',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $txn = Transaction::query()->findOrFail($id);
        $service = app(TransactionCollectionPhotoService::class);
        $payload = ['base64' => base64_encode('photo-bytes')];

        $this->assertFalse($service->hasRequiredPhotos($id));

        for ($i = 1; $i <= 5; $i++) {
            $result = $service->saveFromBase64($txn, $payload, 1);
            $this->assertTrue($result['ok'], 'photo '.$i.' should save');
            $this->assertSame($i, $result['photo']['count']);
            $this->assertSame(5, $result['photo']['photos_max']);
            $this->assertTrue($result['photo']['photos_complete']);
            $this->assertSame($i >= 5, $result['photo']['photos_at_max']);
        }

        $blocked = $service->saveFromBase64($txn, $payload, 1);
        $this->assertFalse($blocked['ok']);
        $this->assertStringContainsString('สูงสุด 5', $blocked['message']);
        $this->assertSame(5, $service->countActive($id));
    }
}
