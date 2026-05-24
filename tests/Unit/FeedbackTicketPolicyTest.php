<?php

namespace Tests\Unit;

use App\Models\FeedbackTicket;
use App\Models\Role;
use App\Models\User;
use App\Policies\FeedbackTicketPolicy;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

class FeedbackTicketPolicyTest extends TestCase
{
    public function test_system_admin_can_delete_feedback_ticket(): void
    {
        $user = $this->userWithRoles(['System Admin']);
        $ticket = new FeedbackTicket(['id' => 1]);
        $policy = new FeedbackTicketPolicy;

        $this->assertTrue($policy->delete($user, $ticket));
        $this->assertTrue($user->canDeleteFeedbackTickets());
    }

    public function test_non_admin_with_feedback_tickets_permission_cannot_delete(): void
    {
        $user = $this->userWithRoles(['Helpdesk'], ['feedback_tickets' => true], 3000);
        $ticket = new FeedbackTicket(['id' => 1]);
        $policy = new FeedbackTicketPolicy;

        $this->assertTrue($user->canManageFeedbackTickets());
        $this->assertFalse($user->canDeleteFeedbackTickets());
        $this->assertFalse($policy->delete($user, $ticket));
    }

    public function test_highest_hierarchy_level_can_delete_without_admin_role_name(): void
    {
        $user = $this->userWithRoles(['ผู้ดูแล'], ['feedback_tickets' => true], 100000);
        $ticket = new FeedbackTicket(['id' => 1]);
        $policy = new FeedbackTicketPolicy;

        $this->assertTrue($user->canDeleteFeedbackTickets());
        $this->assertTrue($policy->delete($user, $ticket));
    }

    public function test_explicit_delete_permission_allows_delete(): void
    {
        $user = $this->userWithRoles(['Helpdesk'], [
            'feedback_tickets' => true,
            'feedback_tickets_delete' => true,
        ], 3000);
        $ticket = new FeedbackTicket(['id' => 1]);
        $policy = new FeedbackTicketPolicy;

        $this->assertTrue($user->canDeleteFeedbackTickets());
        $this->assertTrue($policy->delete($user, $ticket));
    }

    public function test_staff_can_close_open_ticket(): void
    {
        $user = $this->userWithRoles(['Helpdesk'], ['feedback_tickets' => true], 3000);
        $ticket = new FeedbackTicket(['id' => 1, 'status' => FeedbackTicket::STATUS_PENDING]);
        $policy = new FeedbackTicketPolicy;

        $this->assertTrue($policy->close($user, $ticket));
    }

    public function test_cannot_close_already_closed_ticket(): void
    {
        $user = $this->userWithRoles(['Helpdesk'], ['feedback_tickets' => true], 3000);
        $ticket = new FeedbackTicket(['id' => 1, 'status' => FeedbackTicket::STATUS_CLOSED]);
        $policy = new FeedbackTicketPolicy;

        $this->assertFalse($policy->close($user, $ticket));
    }

    public function test_manage_permission_without_delete_cannot_delete(): void
    {
        $user = $this->userWithRoles(['Helpdesk'], ['feedback_tickets' => true], 3000);
        $ticket = new FeedbackTicket(['id' => 1, 'status' => FeedbackTicket::STATUS_PENDING]);
        $policy = new FeedbackTicketPolicy;

        $this->assertTrue($policy->close($user, $ticket));
        $this->assertFalse($policy->delete($user, $ticket));
    }

    /**
     * @param  list<string>  $roleNames
     * @param  array<string, bool>  $webPermissions
     */
    private function userWithRoles(array $roleNames, array $webPermissions = [], ?int $hierarchyLevel = null): User
    {
        $user = new User;
        $roles = new Collection(array_map(
            fn (string $name) => new Role([
                'name' => $name,
                'inactive' => 0,
                'web_permissions' => $webPermissions,
                'hierarchy_level' => $hierarchyLevel,
            ]),
            $roleNames
        ));
        $user->setRelation('active_roles', $roles);

        return $user;
    }
}
