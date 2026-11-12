<?php

namespace App\Services;

use App\Models\Team;
use App\Models\Ticket;

class TicketRouter
{
    /**
     * The team responsible for a ticket: the application's team, then the
     * category's team, then the first team linked to the ticket's customer.
     */
    public function resolveTeam(Ticket $ticket): ?Team
    {
        $ticket->loadMissing(['application.team', 'category.team', 'customer.teams']);

        return $ticket->application?->team
            ?? $ticket->category?->team
            ?? $ticket->customer?->teams->sortBy('id')->first();
    }
}
