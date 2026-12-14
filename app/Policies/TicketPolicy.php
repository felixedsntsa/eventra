<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    /**
     * Determine whether the user can view the ticket.
     *
     * Only the attendee who owns the registration may view its ticket.
     */
    public function view(User $user, Ticket $ticket): bool
    {
        return $ticket->registration()
            ->where('attendee_id', $user->id)
            ->exists();
    }
}
