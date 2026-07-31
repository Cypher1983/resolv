<?php

namespace App\Notifications;

use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketAssigned extends Notification implements ShouldQueue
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
            ->subject("Ticket assigned to you: {$this->ticket->reference_id}")
            ->line("You have been assigned to ticket {$this->ticket->reference_id}.")
            ->line("Subject: {$this->ticket->subject}")
            ->action('View Ticket', route('tickets.show', $this->ticket))
            ->line('You are receiving this because you were assigned to this ticket.');
    }
}
