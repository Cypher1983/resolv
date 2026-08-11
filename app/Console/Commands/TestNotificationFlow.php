<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\Priority;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use App\Notifications\TicketAssigned;
use App\Notifications\TicketClosed;
use App\Notifications\TicketCreated;
use App\Notifications\TicketLinkedToCustomer;
use App\Notifications\TicketPriorityChanged;
use App\Notifications\TicketReplyPosted;
use App\Notifications\TicketUnassigned;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;

#[Signature('notifications:test-flow')]
#[Description('Walks a throwaway ticket through its full lifecycle to trigger every notification (check Mailtrap after running)')]
class TestNotificationFlow extends Command
{
    public function handle(): void
    {
        if (app()->environment('production')) {
            $this->error('Refusing to run in production.');

            return;
        }

        $admin = User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))->first();
        $agents = User::whereHas('roles', fn ($q) => $q->where('name', 'agent'))->take(2)->get();
        $customerUser = User::whereHas('roles', fn ($q) => $q->where('name', 'customer'))->first();

        if (! $admin || $agents->count() < 2 || ! $customerUser) {
            $this->error('Need at least 1 admin, 2 agents and 1 customer user. Run the DatabaseSeeder first.');

            return;
        }

        [$agentOne, $agentTwo] = $agents;
        $urgent = Priority::where('slug', 'urgent')->first();
        $high = Priority::where('slug', 'high')->first();

        // 1. New ticket -> TicketCreated (admins)
        $ticket = Ticket::create([
            'subject' => 'Test flow: ' . now()->toDateTimeString(),
            'description' => 'Ticket created by notifications:test-flow for manual QA.',
            'status' => 'open',
            'priority' => $high?->slug ?? 'high',
            'user_id' => $customerUser->id,
        ]);
        Notification::send(collect([$admin]), new TicketCreated($ticket));
        $this->info("1. TicketCreated -> admin ({$admin->email})");

        // 2. Assign -> TicketAssigned
        $ticket->update(['assigned_to' => $agentOne->id]);
        $agentOne->notify(new TicketAssigned($ticket));
        $this->info("2. TicketAssigned -> {$agentOne->email}");

        // 3. Reassign -> TicketAssigned (new) + TicketUnassigned (previous)
        $ticket->update(['assigned_to' => $agentTwo->id]);
        $agentTwo->notify(new TicketAssigned($ticket));
        $agentOne->notify(new TicketUnassigned($ticket));
        $this->info("3. TicketAssigned -> {$agentTwo->email}, TicketUnassigned -> {$agentOne->email}");

        // 4. Priority change -> TicketPriorityChanged (assigned agent)
        $previousPriority = $ticket->priority;
        $ticket->update(['priority' => $urgent?->slug ?? 'urgent']);
        $agentTwo->notify(new TicketPriorityChanged($ticket, $previousPriority, $ticket->priority));
        $this->info("4. TicketPriorityChanged ({$previousPriority} -> {$ticket->priority}) -> {$agentTwo->email}");

        // 5. Internal note from admin -> TicketReplyPosted (assigned agent)
        $note = TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $admin->id,
            'body' => 'Internal note for QA.',
            'is_internal' => true,
        ]);
        $agentTwo->notify(new TicketReplyPosted($ticket, $note));
        $this->info("5. TicketReplyPosted (internal) -> {$agentTwo->email}");

        // 6. Close the ticket -> TicketClosed (requester)
        $ticket->update(['status' => 'closed', 'closed_at' => now()]);
        $ticket->notifyRequester(new TicketClosed($ticket));
        $this->info("6. TicketClosed -> requester ({$customerUser->email})");

        // 7. Customer replies to closed ticket -> reopens -> TicketReopened + TicketReplyPosted
        $reply = TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $customerUser->id,
            'body' => 'Still broken, reopening.',
            'is_internal' => false,
        ]);
        $ticket->update(['status' => 'open', 'resolved_at' => null]);
        $agentTwo->notify(new \App\Notifications\TicketReopened($ticket));
        $agentTwo->notify(new TicketReplyPosted($ticket, $reply));
        $this->info("7. TicketReopened + TicketReplyPosted -> {$agentTwo->email}");

        // 8. Link to a customer account -> TicketLinkedToCustomer (customer's team users)
        $customer = Customer::first();
        if ($customer) {
            $team = Team::first();
            if ($team && ! $customer->teams()->where('teams.id', $team->id)->exists()) {
                $customer->teams()->attach($team->id);
            }
            $ticket->customers()->syncWithoutDetaching([$customer->id]);
            $teamUsers = $customer->teams()->with('users')->get()->flatMap(fn ($t) => $t->users)->unique('id');
            if ($teamUsers->isNotEmpty()) {
                Notification::send($teamUsers, new TicketLinkedToCustomer($ticket, $customer));
                $this->info("8. TicketLinkedToCustomer -> " . $teamUsers->pluck('email')->implode(', '));
            } else {
                $this->warn('8. Skipped TicketLinkedToCustomer: customer has no team users.');
            }
        } else {
            $this->warn('8. Skipped TicketLinkedToCustomer: no Customer records exist.');
        }

        // 9. SLA breach -> backdate a ticket past its priority's time_to_resolve, then run the real check
        $slaTicket = Ticket::create([
            'subject' => 'Test flow SLA breach: ' . now()->toDateTimeString(),
            'description' => 'Backdated ticket to trigger tickets:check-sla-breaches.',
            'status' => 'open',
            'priority' => $urgent?->slug ?? 'urgent',
            'user_id' => $customerUser->id,
            'assigned_to' => $agentOne->id,
        ]);
        $slaTicket->forceFill(['created_at' => now()->subHours(($urgent?->time_to_resolve ?? 4) + 1)])->save();
        Artisan::call('tickets:check-sla-breaches');
        $this->info('9. tickets:check-sla-breaches -> ' . trim(Artisan::output()));

        $this->newLine();
        $this->info("Done. Test tickets: {$ticket->reference_id}, {$slaTicket->reference_id}. Check Mailtrap inbox for all 9 emails.");
    }
}
