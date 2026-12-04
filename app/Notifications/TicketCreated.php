<?php

namespace App\Notifications;

use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketCreated extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Ticket $ticket,
        // True for the team alert sent when nobody could be assigned, rather than the admin copy
        public bool $toTeam = false,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("New ticket: {$this->ticket->reference_id}")
            ->line("A new ticket has been submitted: {$this->ticket->reference_id}.")
            ->line("Subject: {$this->ticket->subject}")
            ->action('View Ticket', route('tickets.show', $this->ticket))
            ->line($this->toTeam
                ? "You are receiving this because you are in the {$this->ticket->team?->name} team and nobody could be assigned automatically."
                : 'You are receiving this because you are an administrator.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'ticket_id' => $this->ticket->id,
            'reference_id' => $this->ticket->reference_id,
            'message' => "New ticket submitted: {$this->ticket->reference_id} — {$this->ticket->subject}",
            'url' => route('tickets.show', $this->ticket),
        ];
    }
}
