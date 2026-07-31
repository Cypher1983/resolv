<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketSlaBreached;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

#[Signature('tickets:check-sla-breaches')]
#[Description('Notify agents/admins about tickets that have exceeded their priority SLA')]
class CheckTicketSlaBreaches extends Command
{
    public function handle(): void
    {
        $tickets = Ticket::with('assignedAgent', 'prioritySetting')
            ->whereNotIn('status', ['resolved', 'closed'])
            ->whereNull('sla_breached_at')
            ->get()
            ->filter(function (Ticket $ticket) {
                $hours = $ticket->prioritySetting?->time_to_resolve;

                return $hours && $ticket->created_at->addHours($hours)->isPast();
            });

        foreach ($tickets as $ticket) {
            if ($ticket->assignedAgent) {
                $ticket->assignedAgent->notify(new TicketSlaBreached($ticket));
            } else {
                $admins = User::whereHas('roles', fn($q) => $q->where('name', 'admin')->where('guard_name', 'web'))->get();

                if ($admins->isNotEmpty()) {
                    Notification::send($admins, new TicketSlaBreached($ticket));
                }
            }

            $ticket->update(['sla_breached_at' => now()]);
        }

        $this->info("Checked SLA breaches: {$tickets->count()} ticket(s) notified.");
    }
}
