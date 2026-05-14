<?php

namespace App\Policies;

use App\Models\FeedbackTicketAttachment;
use App\Models\User;

class FeedbackTicketAttachmentPolicy
{
    public function delete(User $user, FeedbackTicketAttachment $attachment): bool
    {
        $attachment->loadMissing('ticket');

        if ((int) $attachment->ticket->user_id === (int) $user->id) {
            return true;
        }

        return $user->canManageFeedbackTickets();
    }
}
