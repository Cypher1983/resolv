<?php

namespace App\Notifications;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketSubmitted extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Ticket $ticket,
    ) {
    }

    public function via(object $notifiable): array
    {
        return $this->ticket->user_id ? ['mail', 'database'] : ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject("We've received your ticket: {$this->ticket->reference_id}")
            ->line("Thanks for reaching out. Your ticket has been received.")
            ->line("Reference: {$this->ticket->reference_id}")
            ->line("Subject: {$this->ticket->subject}");

        if ($notifiable instanceof User) {
            $message->action('View Ticket', route('tickets.show', $this->ticket));
        } else {
            $message->action('Track Your Ticket', $this->ticket->guestTrackUrl());
        }

        return $message->line("We'll be in touch as soon as an agent picks this up.");
    }

    public function toArray(object $notifiable): array
    {
        return [
            'ticket_id' => $this->ticket->id,
            'reference_id' => $this->ticket->reference_id,
            'message' => "We've received your ticket {$this->ticket->reference_id}: {$this->ticket->subject}",
            'url' => route('tickets.show', $this->ticket),
        ];
    }
}
