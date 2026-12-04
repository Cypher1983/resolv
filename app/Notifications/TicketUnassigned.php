<?php

namespace App\Notifications;

use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketUnassigned extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Ticket $ticket,
        // False when the ticket was left with nobody assigned, rather than passed to someone else
        public bool $reassigned = true,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(($this->reassigned ? 'Ticket reassigned' : 'Ticket unassigned').": {$this->ticket->reference_id}")
            ->line("Ticket {$this->ticket->reference_id} has been ".($this->reassigned ? 'reassigned to another agent.' : 'unassigned and nobody is assigned to it now.'))
            ->line("Subject: {$this->ticket->subject}")
            ->action('View Ticket', route('tickets.show', $this->ticket))
            ->line('You are receiving this because you were previously assigned to this ticket.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'ticket_id' => $this->ticket->id,
            'reference_id' => $this->ticket->reference_id,
            'message' => "Ticket {$this->ticket->reference_id} was ".($this->reassigned ? 'reassigned to another agent' : 'unassigned').": {$this->ticket->subject}",
            'url' => route('tickets.show', $this->ticket),
        ];
    }
}
