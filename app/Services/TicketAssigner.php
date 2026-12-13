<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketAssigned;
use App\Notifications\TicketUnassigned;

/**
 * Assigns or unassigns a ticket the one way the web app and the API share:
 * the new agent is told and marked as last assigned, the previous one is told
 * the ticket left them.
 */
class TicketAssigner
{
    public function assign(Ticket $ticket, ?User $assignee): void
    {
        $previousAssignee = $ticket->assigned_to;

        $ticket->update(['assigned_to' => $assignee?->id]);

        if ($assignee && $assignee->id !== $previousAssignee) {
            $assignee->forceFill(['last_assigned_at' => now()])->save();
            $assignee->notify(new TicketAssigned($ticket));

            if ($previousAssignee) {
                User::find($previousAssignee)?->notify(new TicketUnassigned($ticket));
            }
        } elseif (! $assignee && $previousAssignee) {
            User::find($previousAssignee)?->notify(new TicketUnassigned($ticket, reassigned: false));
        }
    }
}
