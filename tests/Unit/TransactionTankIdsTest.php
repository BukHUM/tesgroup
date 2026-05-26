<?php

namespace Tests\Unit;

use App\Support\TransactionTankIds;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TransactionTankIdsTest extends TestCase
{
    #[Test]
    public function it_parses_csv_and_skips_null_tokens(): void
    {
        $tokens = TransactionTankIds::parse('BIN-001, null, BIN-002, .00');

        $this->assertSame(['BIN-001', 'BIN-002'], $tokens);
    }

    #[Test]
    public function it_returns_empty_for_blank(): void
    {
        $this->assertSame([], TransactionTankIds::parse(null));
        $this->assertSame([], TransactionTankIds::parse('  '));
    }
}
