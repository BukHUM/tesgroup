<?php

namespace Tests\Feature;

use App\Models\FeedbackTicket;
use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use App\Services\FeedbackNotificationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class FeedbackNotificationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! in_array(config('database.default'), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Feedback notification tests require MySQL.');
        }

        if ((string) config('database.connections.mysql.database') === 'tesgroup_test') {
            $this->markTestSkipped('tesgroup_test migrations incomplete — run against tesgroup via phpunit.integration.xml');
        }
    }

    public function test_ticket_created_notifies_other_managers_not_reporter(): void
    {
        [$reporter, $manager] = $this->seedReporterAndManager();

        $ticket = FeedbackTicket::create([
            'user_id' => $reporter->id,
            'type' => FeedbackTicket::TYPE_BUG,
            'subject' => 'notify managers '.uniqid(),
            'body' => '<p>test</p>',
            'status' => FeedbackTicket::STATUS_PENDING,
            'priority' => 'normal',
        ]);

        app(FeedbackNotificationService::class)->ticketCreated($ticket, $reporter);

        $this->assertDatabaseHas('tb_notifications', [
            'user_id' => $manager->id,
            'type' => 'feedback_ticket_created',
        ]);

        $this->assertDatabaseMissing('tb_notifications', [
            'user_id' => $reporter->id,
            'type' => 'feedback_ticket_created',
        ]);
    }

    public function test_status_change_notifies_reporter(): void
    {
        [$reporter, $manager] = $this->seedReporterAndManager();

        $ticket = FeedbackTicket::create([
            'user_id' => $reporter->id,
            'type' => FeedbackTicket::TYPE_BUG,
            'subject' => 'status notify '.uniqid(),
            'body' => '<p>test</p>',
            'status' => FeedbackTicket::STATUS_PENDING,
            'priority' => 'normal',
        ]);

        app(FeedbackNotificationService::class)->statusChanged(
            $ticket,
            $manager,
            FeedbackTicket::STATUS_PENDING,
            FeedbackTicket::STATUS_IN_PROGRESS,
        );

        $this->assertDatabaseHas('tb_notifications', [
            'user_id' => $reporter->id,
            'type' => 'feedback_ticket_status',
        ]);
    }

    public function test_staff_reply_notifies_reporter(): void
    {
        [$reporter, $manager] = $this->seedReporterAndManager();

        $ticket = FeedbackTicket::create([
            'user_id' => $reporter->id,
            'type' => FeedbackTicket::TYPE_BUG,
            'subject' => 'reply notify '.uniqid(),
            'body' => '<p>test</p>',
            'status' => FeedbackTicket::STATUS_PENDING,
            'priority' => 'normal',
        ]);

        app(FeedbackNotificationService::class)->staffReplied(
            $ticket,
            $manager,
            'กำลังดำเนินการ',
            false,
        );

        $this->assertDatabaseHas('tb_notifications', [
            'user_id' => $reporter->id,
            'type' => 'feedback_ticket_reply_staff',
        ]);
    }

    public function test_high_hierarchy_role_is_feedback_manager(): void
    {
        $manager = $this->createUser('hierarchy_mgr');
        $role = Role::query()->firstOrCreate(
            ['name' => 'CustomHighLevel'],
            [
                'description' => 'Test high hierarchy',
                'hierarchy_level' => 100000,
                'inactive' => 0,
                'web_permissions' => [],
            ]
        );
        $manager->roles()->syncWithoutDetaching([$role->id]);

        $this->assertContains(
            (int) $manager->fresh()->id,
            \App\Support\FeedbackManagerUserIds::resolve()
        );
    }

    /**
     * @return array{0: User, 1: User}
     */
    private function seedReporterAndManager(): array
    {
        $reporter = $this->createUser('reporter');
        $manager = $this->createUser('manager');

        $role = Role::query()->firstOrCreate(
            ['name' => 'FeedbackTestManager'],
            [
                'description' => 'Test feedback manager',
                'hierarchy_level' => 100,
                'inactive' => 0,
                'web_permissions' => ['feedback_tickets' => true],
            ]
        );

        $manager->roles()->syncWithoutDetaching([$role->id]);

        return [$reporter->fresh(), $manager->fresh(['roles'])];
    }

    private function createUser(string $prefix): User
    {
        return User::create([
            'uname' => $prefix.'_'.Str::random(6),
            'full_name' => ucfirst($prefix).' Test',
            'email' => $prefix.'_'.Str::random(8).'@example.com',
            'password' => bcrypt('password'),
            'inactive' => 0,
        ]);
    }
}
