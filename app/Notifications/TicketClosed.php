<?php

namespace App\Notifications;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class TicketClosed extends Notification implements ShouldQueue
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
        $message = (new MailMessage)
            ->subject("Ticket closed: {$this->ticket->reference_id}")
            ->line("Your ticket {$this->ticket->reference_id} has been closed.")
            ->line("Subject: {$this->ticket->subject}");

        if ($notifiable instanceof User) {
            $message->action('View Ticket', route('tickets.show', $this->ticket));
        } else {
            $message->action('Track Your Ticket', $this->ticket->guestTrackUrl());
        }

        $message->line('If you believe this was closed in error, open the ticket with the button above and add a reply there to reopen it.');

        $feedbackUrl = URL::temporarySignedRoute(
            'tickets.feedback.show',
            now()->addDays(14),
            ['ticket' => $this->ticket->id],
        );

        return $message->line("How did we do? [Rate your experience]({$feedbackUrl}).");
    }
}
