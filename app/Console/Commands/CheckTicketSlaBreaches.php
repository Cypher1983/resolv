<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketEscalated;
use App\Notifications\TicketSlaBreached;
use App\Notifications\TicketSlaWarning;
use App\Services\BusinessCalendar;
use App\Services\SlaClock;
use App\Services\TicketEscalator;
use App\Services\TicketRecipients;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Notifications\Notification as NotificationContract;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

#[Signature('tickets:check-sla-breaches')]
#[Description('Notify agents/admins about tickets approaching or exceeding their SLA (business time, paused while pending)')]
class CheckTicketSlaBreaches extends Command
{
    private const WARNING_THRESHOLD = 0.8;

    public function handle(TicketEscalator $escalator): void
    {
        $clock = new SlaClock(new BusinessCalendar);

        // Paused tickets are waiting on the customer, so their clock is not running.
        $tickets = Ticket::with('assignedAgent', 'team', 'prioritySetting', 'customer.prioritySlas')
            ->whereNotIn('status', ['resolved', 'closed'])
            ->whereNull('sla_breached_at')
            ->whereNull('sla_paused_at')
            ->whereNotNull('sla_due_at')
            ->get();

        $breached = 0;
        $warned = 0;

        foreach ($tickets as $ticket) {
            if ($ticket->sla_due_at->isPast()) {
                $notified = $this->notifyResponders($ticket, new TicketSlaBreached($ticket));
                $escalator->escalate($ticket, TicketEscalated::SLA_BREACHED, $notified);
                $ticket->update(['sla_breached_at' => now()]);
                $breached++;

                continue;
            }

            if ($ticket->sla_warning_sent_at) {
                continue;
            }

            if ($clock->thresholdAt($ticket, self::WARNING_THRESHOLD)?->isPast()) {
                $this->notifyResponders($ticket, new TicketSlaWarning($ticket));
                $ticket->update(['sla_warning_sent_at' => now()]);
                $warned++;
            }
        }

        $this->info("Checked SLA: {$warned} warning(s), {$breached} breach(es) notified.");
    }

    /**
     * @return Collection<int, User>
     */
    private function notifyResponders(Ticket $ticket, NotificationContract $notification): Collection
    {
        $recipients = TicketRecipients::responders($ticket);

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, $notification);
        }

        return $recipients;
    }
}
