<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketAssigned;
use App\Notifications\TicketCreated;
use App\Notifications\TicketLinkedToCustomer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * The steps every newly submitted ticket goes through, whichever channel it came from:
 * customer linking, attachment storage, routing and the creation notifications.
 */
class TicketIntake
{
    public function __construct(private readonly TicketRouter $router) {}

    public function linkToCustomer(Ticket $ticket, ?string $email, ?string $name = null): void
    {
        if (! $email) {
            return;
        }

        if ($ticket->customer_id) {
            return;
        }

        $customer = $ticket->resolveCustomer($email);

        if ($customer) {
            $ticket->update(['customer_id' => $customer->id]);
            $this->addCustomerContact($customer, $email, $name);
            $this->notifyCustomerTeams($ticket, $customer);
        }
    }

    public function addCustomerContact(Customer $customer, string $email, ?string $name): void
    {
        $exists = CustomerContact::whereRaw('LOWER(email) = ?', [strtolower($email)])->exists();

        if (! $exists) {
            $customer->contacts()->create([
                'name'  => $name ?: $email,
                'email' => $email,
            ]);
        }
    }

    public function notifyCustomerTeams(Ticket $ticket, Customer $customer): void
    {
        $users = $customer->teams()->with('users')->get()
            ->flatMap(fn($team) => $team->users)
            ->unique('id');

        if ($users->isNotEmpty()) {
            Notification::send($users, new TicketLinkedToCustomer($ticket, $customer));
        }
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    public function storeAttachments(Ticket $ticket, array $files, ?int $uploadedBy = null): void
    {
        foreach ($files as $file) {
            $path = $file->store('ticket-attachments/' . $ticket->id);

            $ticket->attachments()->create([
                'original_name' => $file->getClientOriginalName(),
                'path' => $path,
                'mime_type' => $file->getClientMimeType(),
                'size' => $file->getSize(),
                'uploaded_by' => $uploadedBy,
            ]);
        }
    }

    /**
     * Route a new ticket to its team/agent and send the creation notifications:
     * admins always hear about it; the assignee gets an assignment notice, or the
     * whole team is told when the ticket is left in its queue.
     */
    public function routeNewTicket(Ticket $ticket): void
    {
        $admins = $this->notifyAdminsOfNewTicket($ticket);
        $assignee = $this->router->route($ticket);

        if ($assignee) {
            $assignee->notify(new TicketAssigned($ticket));

            return;
        }

        $this->notifyResponsibleTeam($ticket, $admins);
    }

    private function notifyAdminsOfNewTicket(Ticket $ticket): Collection
    {
        $admins = User::whereHas('roles', fn($q) => $q->where('name', 'admin')->where('guard_name', 'web'))->get();

        if ($admins->isNotEmpty()) {
            Notification::send($admins, new TicketCreated($ticket));
        }

        return $admins;
    }

    private function notifyResponsibleTeam(Ticket $ticket, Collection $alreadyNotified): void
    {
        $team = $ticket->team;

        if (! $team) {
            return;
        }

        $users = $team->users()->get()->reject(
            fn(User $user) => $alreadyNotified->contains('id', $user->id)
        );

        if ($users->isNotEmpty()) {
            Notification::send($users, new TicketCreated($ticket, toTeam: true));
        }
    }
}
