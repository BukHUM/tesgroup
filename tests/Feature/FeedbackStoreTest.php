<?php

namespace Tests\Feature;

use App\Models\FeedbackTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class FeedbackStoreTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! in_array(config('database.default'), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Feedback store tests require MySQL.');
        }

        if ((string) config('database.connections.mysql.database') === 'tesgroup_test') {
            $this->markTestSkipped('tesgroup_test migrations incomplete — run against tesgroup via phpunit.integration.xml');
        }
    }

    public function test_get_feedback_index_redirects_to_mine(): void
    {
        $user = $this->feedbackUser();

        $this->actingAs($user)
            ->get('/feedback')
            ->assertRedirect(route('feedback.mine', [], false));
    }

    public function test_store_via_json_returns_redirect_url(): void
    {
        $user = $this->feedbackUser();

        $response = $this->actingAs($user)
            ->postJson('/feedback/store', [
                'type' => 'bug',
                'subject' => 'ทดสอบส่งคำขอ '.uniqid(),
                'body' => '<p>รายละเอียดทดสอบ</p>',
                'priority' => 'normal',
            ], [
                'X-Requested-With' => 'XMLHttpRequest',
            ]);

        $response->assertOk();
        $response->assertJson(['success' => true]);

        $ticketId = FeedbackTicket::query()
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->value('id');

        $this->assertNotNull($ticketId);
        $response->assertJson([
            'redirect' => '/feedback/'.$ticketId,
        ]);

        $manager = User::query()->where('email', 'pavis.k@hotmail.com')->first();
        if ($manager) {
            $this->assertDatabaseHas('tb_notifications', [
                'user_id' => $manager->id,
                'type' => 'feedback_ticket_created',
            ]);
        }
    }

    public function test_post_to_feedback_root_still_stores_ticket(): void
    {
        $user = $this->feedbackUser();
        $subject = 'legacy path '.uniqid();

        $response = $this->actingAs($user)
            ->postJson('/feedback', [
                'type' => 'bug',
                'subject' => $subject,
                'body' => '<p>test</p>',
            ], [
                'X-Requested-With' => 'XMLHttpRequest',
            ]);

        $response->assertOk();
        $response->assertJson(['success' => true]);

        $this->assertDatabaseHas('tb_feedback_tickets', [
            'user_id' => $user->id,
            'subject' => $subject,
        ]);
    }

    public function test_store_check_finds_recent_ticket(): void
    {
        $user = $this->feedbackUser();
        $subject = 'store check '.uniqid();

        $ticket = FeedbackTicket::create([
            'user_id' => $user->id,
            'type' => FeedbackTicket::TYPE_BUG,
            'subject' => $subject,
            'body' => '<p>test</p>',
            'status' => FeedbackTicket::STATUS_PENDING,
            'priority' => 'normal',
        ]);

        $this->actingAs($user)
            ->getJson('/feedback/store-check?'.http_build_query(['subject' => $subject]))
            ->assertOk()
            ->assertJson([
                'saved' => true,
                'ticket_id' => $ticket->id,
                'redirect' => '/feedback/'.$ticket->id,
            ]);
    }

    private function feedbackUser(): User
    {
        return User::create([
            'uname' => 'fb_'.Str::random(6),
            'full_name' => 'Feedback Test',
            'email' => 'fb_'.Str::random(8).'@example.com',
            'password' => bcrypt('password'),
            'inactive' => 0,
        ]);
    }
}
