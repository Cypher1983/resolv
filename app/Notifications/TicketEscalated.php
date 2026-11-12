<?php

namespace App\Notifications;

use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent to a team's leads (or admins) when a ticket needs someone senior to step in.
 */
class TicketEscalated extends Notification implements ShouldQueue
{
    use Queueable;

    public const SLA_BREACHED = 'sla_breached';

    public const REMINDER_IGNORED = 'reminder_ignored';

    public const UNASSIGNED = 'unassigned';

    public function __construct(
        public Ticket $ticket,
        public string $reason,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $ticket = $this->ticket;

        return (new MailMessage)
            ->subject("Escalated: {$ticket->reference_id} {$this->headline()}")
            ->line("Ticket {$ticket->reference_id} has been escalated to you: {$this->explanation()}")
            ->line("Subject: {$ticket->subject}")
            ->line('Assignee: '.($ticket->assignedAgent?->name ?? 'Unassigned'))
            ->line('Team: '.($ticket->team?->name ?? 'No team'))
            ->action('View Ticket', route('tickets.show', $ticket));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'ticket_id' => $this->ticket->id,
            'reference_id' => $this->ticket->reference_id,
            'reason' => $this->reason,
            'message' => "Escalated: {$this->ticket->reference_id} {$this->headline()} ({$this->ticket->subject})",
            'url' => route('tickets.show', $this->ticket),
        ];
    }

    public function headline(): string
    {
        return match ($this->reason) {
            self::SLA_BREACHED => 'breached its SLA',
            self::REMINDER_IGNORED => 'still has no reply from support',
            self::UNASSIGNED => 'is still unassigned',
            default => 'needs attention',
        };
    }

    public function explanation(): string
    {
        return match ($this->reason) {
            self::SLA_BREACHED => 'it is past its resolution deadline.',
            self::REMINDER_IGNORED => 'the assignee was reminded but nobody from support has replied since.',
            self::UNASSIGNED => 'nobody has picked it up yet.',
            default => 'it needs attention.',
        };
    }
}
