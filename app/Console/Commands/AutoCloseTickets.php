<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Notifications\TicketAutoResolved;
use App\Services\ReminderSettings;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tickets:auto-close')]
#[Description('Resolve tickets the customer never answered after their reminder')]
class AutoCloseTickets extends Command
{
    public function handle(): void
    {
        $resolved = $this->resolveUnansweredPending();

        $this->info("Resolved {$resolved} unanswered ticket(s).");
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
            $ticket->update(['status' => 'resolved', 'resolved_at' => now()]);
            $ticket->notifyRequester(new TicketAutoResolved($ticket, $days));
        }

        return $tickets->count();
    }
}
