<?php

namespace App\Observers;

use App\Models\Ticket;
use App\Services\SlaClock;

/**
 * Keeps a ticket's SLA due date in step with its lifecycle, wherever the change comes from
 * (status dropdown, automatic status changes on replies, priority edits, customer linking).
 */
class TicketSlaObserver
{
    private const FINISHED = ['resolved', 'closed'];

    public function created(Ticket $ticket): void
    {
        $clock = new SlaClock;
        $clock->start($ticket);

        $ticket->saveQuietly();
    }

    public function updating(Ticket $ticket): void
    {
        $statusChanged = $ticket->isDirty('status');
        $termsChanged = $ticket->isDirty(['priority', 'customer_id']);

        if (! $statusChanged && ! $termsChanged) {
            return;
        }

        // The SLA hours come from these relations; drop cached copies so a new priority/customer is used.
        $ticket->unsetRelation('prioritySetting')->unsetRelation('customer');

        $clock = new SlaClock;

        if ($statusChanged) {
            $from = $ticket->getOriginal('status');
            $to = $ticket->status;

            if ($to === 'pending' && $from !== 'pending') {
                $clock->pause($ticket);
            } elseif ($from === 'pending' && $to !== 'pending') {
                $clock->resume($ticket);
            }
        }

        if ($termsChanged) {
            $clock->recalculate($ticket);
        }

        if ($statusChanged) {
            $wasFinished = in_array($ticket->getOriginal('status'), self::FINISHED, true);
            $isFinished = in_array($ticket->status, self::FINISHED, true);

            if ($isFinished && ! $wasFinished) {
                $clock->recordOutcome($ticket);
            } elseif ($wasFinished && ! $isFinished) {
                $clock->clearOutcome($ticket);
            }
        }
    }
}
