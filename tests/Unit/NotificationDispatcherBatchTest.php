<?php

namespace Tests\Unit;

use App\Http\Controllers\NotificationController;
use App\Models\Notification;
use App\Models\User;
use App\Services\UserNotificationPreferenceService;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\SafeRefreshDatabase;
use Tests\TestCase;

class NotificationDispatcherBatchTest extends TestCase
{
    use SafeRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! in_array(config('database.default'), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Notification batch tests require MySQL.');
        }
    }

    public function test_create_notifications_for_users_inserts_rows_for_each_user(): void
    {
        $users = User::factory()->count(3)->create();

        NotificationController::createNotificationsForUsers(
            'transaction_completed',
            'ทดสอบ',
            'ข้อความทดสอบ',
            $users->pluck('id')->all(),
            ['approved_count' => 2],
        );

        $this->assertSame(3, Notification::query()->where('type', 'transaction_completed')->count());
    }

    public function test_filter_allowed_user_ids_loads_preferences_once(): void
    {
        $users = User::factory()->count(2)->create();
        $prefs = app(UserNotificationPreferenceService::class);

        DB::table('tb_user_notification_preferences')->insert([
            [
                'user_id' => $users[0]->id,
                'channel' => 'web',
                'event_key' => 'transaction_completed',
                'enabled' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $allowed = $prefs->filterAllowedUserIds(
            $users->pluck('id')->all(),
            'transaction_completed',
            'web',
        );

        $prefQueries = collect(DB::getQueryLog())
            ->filter(fn (array $query) => str_contains($query['query'], 'tb_user_notification_preferences'))
            ->count();

        $this->assertSame([(int) $users[1]->id], $allowed);
        $this->assertSame(1, $prefQueries);
    }
}
