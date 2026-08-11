<?php

namespace Tests\Unit;

use App\Services\NotificationRuleService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NotificationRuleServiceMemoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_notification_rules');
        Schema::create('tb_notification_rules', function (Blueprint $table) {
            $table->id();
            $table->string('event_key', 100);
            $table->string('channel', 32);
            $table->unsignedTinyInteger('enabled')->default(0);
            $table->string('recipient_mode', 50)->default('none');
            $table->text('recipient_payload')->nullable();
            $table->timestamps();
            $table->unique(['event_key', 'channel']);
        });

        DB::table('tb_notification_rules')->insert([
            [
                'event_key' => 'transaction_created',
                'channel' => 'web',
                'enabled' => 1,
                'recipient_mode' => 'none',
                'recipient_payload' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'event_key' => 'transaction_created',
                'channel' => 'email',
                'enabled' => 0,
                'recipient_mode' => 'none',
                'recipient_payload' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function test_all_matrix_and_find_rule_hit_table_once(): void
    {
        $queries = 0;
        DB::listen(function ($query) use (&$queries): void {
            if (preg_match('/from [`"]?tb_notification_rules[`"]?/i', $query->sql) === 1) {
                $queries++;
            }
        });

        $service = app(NotificationRuleService::class);
        $all = $service->all();
        $matrix = $service->matrix();
        $this->assertTrue($service->isEnabled('transaction_created', 'web'));
        $this->assertFalse($service->isEnabled('transaction_created', 'email'));
        $this->assertSame($all->count(), collect($matrix)->flatten(1)->count());

        $this->assertSame(1, $queries);
    }
}
