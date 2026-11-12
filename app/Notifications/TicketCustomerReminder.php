<?php

namespace App\Notifications;

use App\Models\Ticket;
use App\Models\User;
use App\Services\ReminderSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketCustomerReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Ticket $ticket,
        public int $idleDays,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject("Waiting on your reply: {$this->ticket->reference_id}")
            ->line("Your ticket {$this->ticket->reference_id} has been waiting on your reply for {$this->idleDays} day(s).")
            ->line("Subject: {$this->ticket->subject}");

        if ($notifiable instanceof User) {
            $message->action('View Ticket', route('tickets.show', $this->ticket));
        } else {
            $message->action('View Ticket', $this->ticket->guestTrackUrl());
        }

        $resolveAfter = ReminderSettings::get('resolve_pending_days');

        return $message->line($resolveAfter
            ? "If we don't hear from you within {$resolveAfter} day(s), we'll mark the ticket as resolved. You can still reply afterwards to reopen it."
            : 'If your issue is resolved, no action is needed.');
    }
}
