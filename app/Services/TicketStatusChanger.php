<?php

namespace App\Services;

use App\Models\Ticket;
use App\Notifications\TicketClosed;

/**
 * Changes a ticket's status the one way the web app and the API share: the
 * resolved and closed dates follow it, and closing tells the requester.
 */
class TicketStatusChanger
{
    public const STATUSES = ['open', 'pending', 'resolved', 'closed'];

    public function change(Ticket $ticket, string $status): void
    {
        $updates = ['status' => $status];
        $wasClosed = $ticket->status === 'closed';

        if ($status === 'resolved' && ! $ticket->resolved_at) {
            $updates['resolved_at'] = now();
        }

        if ($status === 'closed' && ! $ticket->closed_at) {
            $updates['closed_at'] = now();
        }

        // Reopening clears the resolved date (as a customer reply does), so resolving again
        // records the new date: reports and auto-close both go by it.
        if (in_array($status, ['open', 'pending'], true)) {
            $updates['resolved_at'] = null;
        }

        $ticket->update($updates);

        if ($status === 'closed' && ! $wasClosed) {
            $ticket->notifyRequester(new TicketClosed($ticket));
        }
    }
}
