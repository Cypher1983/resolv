<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Notifications\TicketEscalated;
use App\Services\ReminderSettings;
use App\Services\TicketEscalator;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tickets:escalate')]
#[Description('Escalate tickets to their team leads when an agent reminder goes unanswered')]
class EscalateTickets extends Command
{
    public function handle(TicketEscalator $escalator): void
    {
        $ignored = $this->escalateIgnoredReminders($escalator);

        $this->info("Escalated {$ignored} ignored reminder(s).");
    }

    /**
     * Open tickets whose agent reminder has gone unanswered. A staff reply clears the
     * reminder, so a ticket that still carries one has had no reply since.
     */
    private function escalateIgnoredReminders(TicketEscalator $escalator): int
    {
        $days = ReminderSettings::get('escalate_ignored_reminder_days');

        if (! $days) {
            return 0;
        }

        $tickets = Ticket::with('assignedAgent', 'team')
            ->where('status', 'open')
            ->whereNull('escalated_at')
            ->whereNotNull('agent_reminder_sent_at')
            ->where('agent_reminder_sent_at', '<=', now()->subDays($days))
            ->get();

        foreach ($tickets as $ticket) {
            $escalator->escalate($ticket, TicketEscalated::REMINDER_IGNORED);
            $ticket->updateQuietly(['escalated_at' => now()]);
        }

        return $tickets->count();
    }
}
