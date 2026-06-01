<?php

namespace Tests\Feature;

use App\Models\FeedbackTicket;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class FeedbackReplyTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! in_array(config('database.default'), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Feedback reply tests require MySQL.');
        }

        if ((string) config('database.connections.mysql.database') === 'tesgroup_test') {
            $this->markTestSkipped('tesgroup_test migrations incomplete — run against tesgroup via phpunit.integration.xml');
        }
    }

    public function test_admin_can_reply_via_post_json(): void
    {
        [$reporter, $admin, $ticket] = $this->seedOpenTicket();

        $response = $this->actingAs($admin)
            ->postJson(route('feedback.reply', $ticket, false), [
                'status' => FeedbackTicket::STATUS_IN_PROGRESS,
                'message' => 'กำลังดำเนินการทดสอบ',
            ], [
                'X-Requested-With' => 'XMLHttpRequest',
            ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'status' => FeedbackTicket::STATUS_IN_PROGRESS,
        ]);
        $response->assertJsonStructure([
            'activities_html',
            'status_html',
            'can_reply',
        ]);

        $ticket->refresh();
        $this->assertSame(FeedbackTicket::STATUS_IN_PROGRESS, $ticket->status);
        $this->assertSame('กำลังดำเนินการทดสอบ', $ticket->admin_note);
    }

    public function test_reply_route_rejects_get(): void
    {
        [, $admin, $ticket] = $this->seedOpenTicket();

        $response = $this->actingAs($admin)
            ->getJson(route('feedback.reply', $ticket, false), [
                'X-Requested-With' => 'XMLHttpRequest',
            ]);

        $response->assertStatus(405);
    }

    public function test_show_page_form_uses_relative_post_action(): void
    {
        [, $admin, $ticket] = $this->seedOpenTicket();

        $response = $this->actingAs($admin)
            ->get(route('feedback.show', $ticket, false));

        $response->assertOk();
        $expectedAction = route('feedback.reply', $ticket, false);
        $response->assertSee('id="feedback-reply-form"', false);
        $response->assertSee('action="'.$expectedAction.'"', false);
        $response->assertSee('method="POST"', false);
        $this->assertStringStartsWith('/', $expectedAction);
        $this->assertStringNotContainsString('://', $expectedAction);
    }

    public function test_admin_can_update_status_and_assignee_without_message(): void
    {
        [$reporter, $admin, $ticket] = $this->seedOpenTicket();
        $assignee = $this->createAssignableUser();

        $response = $this->actingAs($admin)
            ->postJson(route('feedback.reply', $ticket, false), [
                'status' => FeedbackTicket::STATUS_RESOLVED,
                'assigned_to' => $assignee->id,
                'message' => '',
            ], [
                'X-Requested-With' => 'XMLHttpRequest',
            ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'status' => FeedbackTicket::STATUS_RESOLVED,
            'ticket_assignee' => $assignee->id,
        ]);

        $ticket->refresh();
        $this->assertSame(FeedbackTicket::STATUS_RESOLVED, $ticket->status);
        $this->assertSame($assignee->id, (int) $ticket->assigned_to);
    }

    /**
     * @return array{0: User, 1: User, 2: FeedbackTicket}
     */
    private function seedOpenTicket(): array
    {
        $reporter = $this->createUser('reporter');
        $admin = $this->createUser('admin');

        $ticket = FeedbackTicket::create([
            'user_id' => $reporter->id,
            'type' => FeedbackTicket::TYPE_FEATURE,
            'subject' => 'ทดสอบ reply',
            'body' => '<p>รายละเอียดทดสอบ</p>',
            'status' => FeedbackTicket::STATUS_PENDING,
            'priority' => 'normal',
        ]);

        return [$reporter, $admin, $ticket];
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

    private function createAssignableUser(): User
    {
        $user = $this->createUser('assignee');
        $roleName = config('feedback.assignable_roles.0', 'System Admin');
        $role = Role::query()->where('name', $roleName)->where('inactive', 0)->first();
        if ($role) {
            $user->roles()->syncWithoutDetaching([$role->id]);
        }

        return $user->fresh(['roles']);
    }
}
