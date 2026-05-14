<?php

namespace App\Policies;

use App\Models\FeedbackTicket;
use App\Models\User;

class FeedbackTicketPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canManageFeedbackTickets();
    }

    public function view(User $user, FeedbackTicket $feedbackTicket): bool
    {
        return $user->canManageFeedbackTickets() || (int) $feedbackTicket->user_id === (int) $user->id;
    }

    public function update(User $user, FeedbackTicket $feedbackTicket): bool
    {
        return $user->canManageFeedbackTickets();
    }
}
