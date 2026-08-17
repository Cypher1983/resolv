<?php

namespace App\Notifications;

use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketAgentReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Ticket $ticket,
        public int $idleDays,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Reminder: {$this->ticket->reference_id} needs attention")
            ->line("Ticket {$this->ticket->reference_id} has had no reply from support for {$this->idleDays} day(s).")
            ->line("Subject: {$this->ticket->subject}")
            ->line('Requester: ' . $this->ticket->requester_name)
            ->action('View Ticket', route('tickets.show', $this->ticket));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'ticket_id' => $this->ticket->id,
            'reference_id' => $this->ticket->reference_id,
            'message' => "Ticket {$this->ticket->reference_id} has had no reply for {$this->idleDays} day(s): {$this->ticket->subject}",
            'url' => route('tickets.show', $this->ticket),
        ];
    }
}
