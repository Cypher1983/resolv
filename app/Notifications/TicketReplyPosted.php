<?php

namespace App\Notifications;

use App\Models\Ticket;
use App\Models\TicketReply;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class TicketReplyPosted extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Ticket $ticket,
        public TicketReply $reply,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $author = $this->reply->user?->name ?? 'Someone';

        $message = (new MailMessage)
            ->subject("New reply on ticket {$this->ticket->reference_id}")
            ->line("{$author} replied to ticket {$this->ticket->reference_id}.")
            ->line("Subject: {$this->ticket->subject}")
            ->line(Str::limit($this->reply->body, 500));

        if ($this->ticket->user_id) {
            $message->action('View Ticket', route('tickets.show', $this->ticket));
        }

        return $message;
    }
}
