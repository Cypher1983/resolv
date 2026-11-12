<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketEscalated;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * Tells a ticket's team leads (or admins) that it needs attention, and records it on the ticket.
 */
class TicketEscalator
{
    /**
     * @param  Collection<int, User>  $alreadyNotified  people who were just told about this ticket another way
     * @return Collection<int, User> the people escalated to
     */
    public function escalate(Ticket $ticket, string $reason, ?Collection $alreadyNotified = null): Collection
    {
        $skip = ($alreadyNotified ?? collect())->pluck('id');
        $recipients = TicketRecipients::leads($ticket)->reject(fn (User $user) => $skip->contains($user->id))->values();

        if ($recipients->isNotEmpty()) {
            $notification = new TicketEscalated($ticket, $reason);
            Notification::send($recipients, $notification);
        }

        activity('ticket')
            ->performedOn($ticket)
            ->causedByAnonymous()
            ->event('escalated')
            ->withProperties([
                'reason' => $reason,
                'recipients' => $recipients->pluck('name')->all(),
            ])
            ->log('Ticket escalated');

        return $recipients;
    }
}
