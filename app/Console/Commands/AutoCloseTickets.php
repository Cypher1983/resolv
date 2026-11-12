<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Notifications\TicketAutoResolved;
use App\Notifications\TicketClosed;
use App\Services\ReminderSettings;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tickets:auto-close')]
#[Description('Resolve tickets the customer never answered, and close tickets resolved a while ago')]
class AutoCloseTickets extends Command
{
    public function handle(): void
    {
        $resolved = $this->resolveUnansweredPending();
        $closed = $this->closeResolved();

        $this->info("Resolved {$resolved} unanswered ticket(s), closed {$closed} resolved ticket(s).");
    }

    /**
     * Pending tickets still waiting on the customer N days after their reminder.
     * A customer reply clears the reminder and reopens the ticket, so these have had none.
     */
    private function resolveUnansweredPending(): int
    {
        $days = ReminderSettings::get('resolve_pending_days');

        if (! $days) {
            return 0;
        }

        $tickets = Ticket::where('status', 'pending')
            ->whereNotNull('customer_reminder_sent_at')
            ->where('customer_reminder_sent_at', '<=', now()->subDays($days))
            ->get();

        foreach ($tickets as $ticket) {
            // A normal update, so the SLA observer records the outcome as for any resolve.
            $ticket->updateAutomatically(
                ['status' => 'resolved', 'resolved_at' => now()],
                "No reply from the customer {$days} day(s) after their reminder.",
            );
            $ticket->notifyRequester(new TicketAutoResolved($ticket, $days));
        }

        return $tickets->count();
    }

    /**
     * Resolved tickets nobody reopened within N days. Feedback stays open after closing.
     */
    private function closeResolved(): int
    {
        $days = ReminderSettings::get('close_resolved_days');

        if (! $days) {
            return 0;
        }

        $tickets = Ticket::where('status', 'resolved')
            ->whereNotNull('resolved_at')
            ->where('resolved_at', '<=', now()->subDays($days))
            ->get();

        foreach ($tickets as $ticket) {
            $ticket->updateAutomatically(
                ['status' => 'closed', 'closed_at' => $ticket->closed_at ?? now()],
                "Resolved {$days} day(s) ago and not reopened.",
            );
            $ticket->notifyRequester(new TicketClosed($ticket));
        }

        return $tickets->count();
    }
}
