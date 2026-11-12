<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketAgentReminder;
use App\Notifications\TicketCustomerReminder;
use App\Services\ReminderSettings;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Notifications\Notification as NotificationContract;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

#[Signature('tickets:send-reminders')]
#[Description('Remind agents about stale open tickets and customers about tickets awaiting their reply')]
class SendTicketReminders extends Command
{
    public function handle(): void
    {
        $agentDays = ReminderSettings::get('agent_reminder_days');
        $customerDays = ReminderSettings::get('customer_reminder_days');

        // A threshold of 0 turns that reminder off.
        $agentReminders = $agentDays ? $this->sendAgentReminders($agentDays) : 0;
        $customerReminders = $customerDays ? $this->sendCustomerReminders($customerDays) : 0;

        $this->info("Sent {$agentReminders} agent reminder(s), {$customerReminders} customer reminder(s).");
    }

    private function sendAgentReminders(int $days): int
    {
        $sent = 0;

        $tickets = Ticket::with('assignedAgent')
            ->where('status', 'open')
            ->whereNull('agent_reminder_sent_at')
            ->where('created_at', '<=', now()->subDays($days))
            ->get();

        foreach ($tickets as $ticket) {
            $lastStaffReplyAt = $ticket->replies()->whereNotNull('user_id')->max('created_at');
            $idleSince = $lastStaffReplyAt ? Carbon::parse($lastStaffReplyAt) : $ticket->created_at;

            if ($idleSince->gt(now()->subDays($days))) {
                continue;
            }

            $this->notifyAgentOrAdmins($ticket, new TicketAgentReminder($ticket, $days));
            $ticket->update(['agent_reminder_sent_at' => now()]);
            $sent++;
        }

        return $sent;
    }

    private function sendCustomerReminders(int $days): int
    {
        $sent = 0;

        $tickets = Ticket::where('status', 'pending')
            ->whereNull('customer_reminder_sent_at')
            ->where('created_at', '<=', now()->subDays($days))
            ->get();

        foreach ($tickets as $ticket) {
            $lastReplyAt = $ticket->replies()->max('created_at');
            $idleSince = $lastReplyAt ? Carbon::parse($lastReplyAt) : $ticket->created_at;

            if ($idleSince->gt(now()->subDays($days))) {
                continue;
            }

            $ticket->notifyRequester(new TicketCustomerReminder($ticket, $days));
            $ticket->update(['customer_reminder_sent_at' => now()]);
            $sent++;
        }

        return $sent;
    }

    private function notifyAgentOrAdmins(Ticket $ticket, NotificationContract $notification): void
    {
        if ($ticket->assignedAgent) {
            $ticket->assignedAgent->notify($notification);

            return;
        }

        $admins = User::whereHas('roles', fn ($q) => $q->where('name', 'admin')->where('guard_name', 'web'))->get();

        if ($admins->isNotEmpty()) {
            Notification::send($admins, $notification);
        }
    }
}
