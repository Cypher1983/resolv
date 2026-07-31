<?php

namespace App\Notifications;

use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketSlaBreached extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Ticket $ticket,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("SLA breached: {$this->ticket->reference_id}")
            ->line("Ticket {$this->ticket->reference_id} has exceeded its resolution SLA.")
            ->line("Subject: {$this->ticket->subject}")
            ->line("Priority: " . ucfirst($this->ticket->priority))
            ->action('View Ticket', route('tickets.show', $this->ticket));
    }
}
