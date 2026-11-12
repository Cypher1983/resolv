<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Notifications\TicketEscalated;
use App\Services\BusinessCalendar;
use App\Services\ReminderSettings;
use App\Services\TicketEscalator;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tickets:escalate')]
#[Description('Escalate tickets to their team leads when an agent reminder goes unanswered or nobody picks them up')]
class EscalateTickets extends Command
{
    public function handle(TicketEscalator $escalator, BusinessCalendar $calendar): void
    {
        $ignored = $this->escalateIgnoredReminders($escalator);
        $unassigned = $this->escalateUnassigned($escalator, $calendar);

        $this->info("Escalated {$ignored} ignored reminder(s), {$unassigned} unassigned ticket(s).");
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

    /**
     * Unfinished tickets nobody has been assigned to for the configured business hours.
     */
    private function escalateUnassigned(TicketEscalator $escalator, BusinessCalendar $calendar): int
    {
        $hours = ReminderSettings::get('escalate_unassigned_hours');

        if (! $hours) {
            return 0;
        }

        // Business time never runs faster than wall-clock time, so this narrows the candidates.
        $tickets = Ticket::with('team')
            ->whereNotIn('status', ['resolved', 'closed'])
            ->whereNull('assigned_to')
            ->whereNull('unassigned_escalated_at')
            ->where('created_at', '<=', now()->subHours($hours))
            ->get()
            ->filter(fn (Ticket $ticket) => $calendar->businessMinutesBetween($ticket->created_at, now()) >= $hours * 60);

        foreach ($tickets as $ticket) {
            $escalator->escalate($ticket, TicketEscalated::UNASSIGNED);
            $ticket->updateQuietly(['unassigned_escalated_at' => now()]);
        }

        return $tickets->count();
    }
}
