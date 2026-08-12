<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketSlaBreached;
use App\Notifications\TicketSlaWarning;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Notifications\Notification as NotificationContract;
use Illuminate\Support\Facades\Notification;

#[Signature('tickets:check-sla-breaches')]
#[Description('Notify agents/admins about tickets approaching or exceeding their priority SLA')]
class CheckTicketSlaBreaches extends Command
{
    private const WARNING_THRESHOLD = 0.8;

    public function handle(): void
    {
        $tickets = Ticket::with('assignedAgent', 'prioritySetting', 'customer.prioritySlas')
            ->whereNotIn('status', ['resolved', 'closed'])
            ->whereNull('sla_breached_at')
            ->get();

        $breached = 0;
        $warned = 0;

        foreach ($tickets as $ticket) {
            $hours = $ticket->effectiveSlaHours();

            if (! $hours) {
                continue;
            }

            $deadline = $ticket->created_at->clone()->addHours($hours);

            if ($deadline->isPast()) {
                $this->notifyAgentOrAdmins($ticket, new TicketSlaBreached($ticket));
                $ticket->update(['sla_breached_at' => now()]);
                $breached++;

                continue;
            }

            if ($ticket->sla_warning_sent_at) {
                continue;
            }

            $warningAt = $ticket->created_at->clone()->addMinutes((int) round($hours * 60 * self::WARNING_THRESHOLD));

            if ($warningAt->isPast()) {
                $this->notifyAgentOrAdmins($ticket, new TicketSlaWarning($ticket));
                $ticket->update(['sla_warning_sent_at' => now()]);
                $warned++;
            }
        }

        $this->info("Checked SLA: {$warned} warning(s), {$breached} breach(es) notified.");
    }

    private function notifyAgentOrAdmins(Ticket $ticket, NotificationContract $notification): void
    {
        if ($ticket->assignedAgent) {
            $ticket->assignedAgent->notify($notification);

            return;
        }

        $admins = User::whereHas('roles', fn($q) => $q->where('name', 'admin')->where('guard_name', 'web'))->get();

        if ($admins->isNotEmpty()) {
            Notification::send($admins, $notification);
        }
    }
}
