<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class TicketReferenceReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Collection $tickets,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject('Your support ticket reference(s)')
            ->line('Here are the support tickets associated with this email address:');

        foreach ($this->tickets as $ticket) {
            $message->line("Reference {$ticket->reference_id} — {$ticket->subject}")
                ->line($ticket->guestTrackUrl());
        }

        return $message->line("If you didn't request this, you can safely ignore this email.");
    }
}
