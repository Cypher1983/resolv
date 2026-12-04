<?php

namespace App\Notifications;

use App\Models\Priority;
use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketPriorityChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Ticket $ticket,
        public string $previousPriority,
        public string $newPriority,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Ticket priority changed: {$this->ticket->reference_id}")
            ->line("The priority of ticket {$this->ticket->reference_id} changed from {$this->name($this->previousPriority)} to {$this->name($this->newPriority)}.")
            ->line("Subject: {$this->ticket->subject}")
            ->action('View Ticket', route('tickets.show', $this->ticket));
    }

    /**
     * The priority's display name, falling back to its slug if it no longer exists.
     */
    private function name(string $slug): string
    {
        return Priority::withTrashed()->where('slug', $slug)->value('name') ?? $slug;
    }
}
