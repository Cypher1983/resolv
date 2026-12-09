<?php

namespace App\Notifications;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the requester their ticket was resolved because they did not reply.
 */
class TicketAutoResolved extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Ticket $ticket,
        public int $waitedDays,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject("Ticket resolved: {$this->ticket->reference_id}")
            ->line("We haven't heard back from you about ticket {$this->ticket->reference_id} for {$this->waitedDays} day(s) since our reminder, so we've marked it as resolved.")
            ->line("Subject: {$this->ticket->subject}")
            ->line('Still need help? Open the ticket below and add a reply there, and it will be reopened.');

        if ($notifiable instanceof User) {
            return $message->action('View Ticket', route('tickets.show', $this->ticket));
        }

        return $message->action('View Ticket', $this->ticket->guestTrackUrl());
    }
}
