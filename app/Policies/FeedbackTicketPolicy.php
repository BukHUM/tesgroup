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

    public function reply(User $user, FeedbackTicket $feedbackTicket): bool
    {
        if ($user->canManageFeedbackTickets()) {
            return true;
        }

        if (! $feedbackTicket->isOwnedBy($user)) {
            return false;
        }

        return ! $feedbackTicket->isClosed();
    }
}
