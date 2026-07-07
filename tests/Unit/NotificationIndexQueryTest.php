<?php

namespace Tests\Unit;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NotificationIndexQueryTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! in_array(config('database.default'), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Notification index query test requires MySQL.');
        }

        if ((string) config('database.connections.mysql.database') === 'tesgroup_test') {
            $this->markTestSkipped('tesgroup_test migrations incomplete — run against tesgroup via phpunit.integration.xml');
        }
    }

    public function test_notifications_index_does_not_count_total_twice_when_filter_is_all(): void
    {
        if (! Schema::hasTable('tb_notifications')) {
            $this->markTestSkipped('tb_notifications table not available.');
        }

        $user = User::factory()->create();

        Notification::query()->create([
            'type' => 'system_update',
            'title' => 'Test',
            'message' => 'Hello',
            'user_id' => $user->id,
        ]);

        $countQueries = 0;
        DB::listen(function ($query) use (&$countQueries): void {
            $sql = strtolower($query->sql);
            if (str_contains($sql, 'select count(*) as aggregate')
                && str_contains($sql, 'tb_notifications')
                && str_contains($sql, 'created_at')) {
                $countQueries++;
            }
        });

        $this->actingAs($user)
            ->get(route('notifications.index', ['filter' => 'all']))
            ->assertOk();

        $this->assertSame(1, $countQueries, 'Expected one retention count query (from paginate), not a duplicate totalCount.');
    }
}
