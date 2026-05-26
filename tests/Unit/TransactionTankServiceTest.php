<?php

namespace Tests\Unit;

use App\Models\TankQrcode;
use App\Models\Transaction;
use App\Models\TransactionDtl;
use App\Services\TransactionTankService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TransactionTankServiceTest extends TestCase
{
    #[Test]
    public function display_csv_from_detail_tank_join(): void
    {
        $transaction = new Transaction();
        $transaction->id = 1;

        $transaction->setRelation('details', collect([
            new TransactionDtl([
                'inactive' => 0,
                'delete_at' => null,
                'seq' => 1,
                'qr_id' => 10,
            ]),
            new TransactionDtl([
                'inactive' => 0,
                'delete_at' => null,
                'seq' => 2,
                'qr_id' => 11,
            ]),
        ]));

        $transaction->details[0]->setRelation('tank', new TankQrcode(['qrcode' => 'BIN-001', 'tank_code' => 'BIN-001']));
        $transaction->details[1]->setRelation('tank', new TankQrcode(['qrcode' => 'BIN-002', 'tank_code' => 'BIN-002']));

        $csv = app(TransactionTankService::class)->displayCsv($transaction);

        $this->assertSame('BIN-001,BIN-002', $csv);
    }

    #[Test]
    public function display_csv_empty_when_no_details(): void
    {
        $transaction = new Transaction();
        $transaction->id = 1;
        $transaction->setRelation('details', collect());

        $csv = app(TransactionTankService::class)->displayCsv($transaction);

        $this->assertSame('', $csv);
    }
}
