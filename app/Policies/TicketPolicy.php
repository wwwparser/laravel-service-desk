<?php

namespace App\Policies;

use App\Models\Ticket;
use Illuminate\Auth\GenericUser;

class TicketPolicy
{
    public function view(GenericUser $user, Ticket $ticket): bool
    {
        return $ticket->workspace_id === $user->workspace
            && ($user->role === 'dispatcher' || $ticket->requester === $user->id);
    }

    public function update(GenericUser $user, Ticket $ticket): bool
    {
        return $user->role === 'dispatcher' && $this->view($user, $ticket);
    }
}
