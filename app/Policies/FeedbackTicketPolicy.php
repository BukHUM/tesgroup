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
        if ($user->canManageFeedbackTickets()) {
            return true;
        }

        if ((int) $feedbackTicket->user_id === (int) $user->id) {
            return true;
        }

        return (int) ($feedbackTicket->assigned_to ?? 0) === (int) $user->id;
    }

    public function update(User $user, FeedbackTicket $feedbackTicket): bool
    {
        return $user->canManageFeedbackTickets();
    }

    public function merge(User $user): bool
    {
        return $user->canManageFeedbackTickets();
    }

    public function delete(User $user, FeedbackTicket $feedbackTicket): bool
    {
        return $user->canDeleteFeedbackTickets();
    }

    public function close(User $user, FeedbackTicket $feedbackTicket): bool
    {
        if (! $user->canManageFeedbackTickets()) {
            return false;
        }

        if ($feedbackTicket->wasMergedAway()) {
            return false;
        }

        return ! $feedbackTicket->isClosed();
    }

    public function reply(User $user, FeedbackTicket $feedbackTicket): bool
    {
        if ($user->canManageFeedbackTickets()) {
            return true;
        }

        if ((int) ($feedbackTicket->assigned_to ?? 0) === (int) $user->id) {
            return ! $feedbackTicket->isClosed();
        }

        if (! $feedbackTicket->isOwnedBy($user)) {
            return false;
        }

        return ! $feedbackTicket->isClosed();
    }
}
