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
        $response->assertJsonStructure(['redirect', 'message']);

        $ticketId = FeedbackTicket::query()
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->value('id');

        $this->assertNotNull($ticketId);
        $response->assertJson([
            'redirect' => '/feedback/'.$ticketId,
        ]);
    }

    public function test_post_to_feedback_root_is_not_allowed(): void
    {
        $user = $this->feedbackUser();

        $this->actingAs($user)
            ->post('/feedback', [
                'type' => 'bug',
                'subject' => 'legacy path',
                'body' => 'test',
            ])
            ->assertStatus(405);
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
