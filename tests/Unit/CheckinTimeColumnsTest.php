<?php

namespace Tests\Unit;

use App\Support\CheckinTimeColumns;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CheckinTimeColumnsTest extends TestCase
{
    public function test_apply_timestamp_sets_both_columns_when_present(): void
    {
        Schema::dropIfExists('tb_checkin');
        Schema::create('tb_checkin', function (Blueprint $table) {
            $table->id();
            $table->timestamp('checkin_time');
            $table->timestamp('checkin_datetime')->nullable();
        });

        $at = now();
        $row = CheckinTimeColumns::applyTimestamp(['user_id' => 1], $at);

        $this->assertSame('checkin_datetime', CheckinTimeColumns::primary());
        $this->assertArrayHasKey('checkin_datetime', $row);
        $this->assertArrayHasKey('checkin_time', $row);
    }

    public function test_apply_timestamp_sets_only_checkin_time_on_legacy_schema(): void
    {
        Schema::dropIfExists('tb_checkin');
        Schema::create('tb_checkin', function (Blueprint $table) {
            $table->id();
            $table->timestamp('checkin_time');
        });

        $at = now();
        $row = CheckinTimeColumns::applyTimestamp(['user_id' => 1], $at);

        $this->assertSame('checkin_time', CheckinTimeColumns::primary());
        $this->assertArrayHasKey('checkin_time', $row);
        $this->assertArrayNotHasKey('checkin_datetime', $row);
    }
}
