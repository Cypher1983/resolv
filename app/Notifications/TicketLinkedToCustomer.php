<?php

namespace App\Notifications;

use App\Models\Customer;
use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketLinkedToCustomer extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Ticket $ticket,
        public Customer $customer,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("New ticket for {$this->customer->name}: {$this->ticket->reference_id}")
            ->line("A new ticket has been linked to {$this->customer->name}, a customer your team supports.")
            ->line("Subject: {$this->ticket->subject}")
            ->action('View Ticket', route('tickets.show', $this->ticket))
            ->line('You are receiving this because your team is linked to this customer.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'ticket_id' => $this->ticket->id,
            'reference_id' => $this->ticket->reference_id,
            'message' => "New ticket for {$this->customer->name}: {$this->ticket->reference_id} — {$this->ticket->subject}",
            'url' => route('tickets.show', $this->ticket),
        ];
    }
}
