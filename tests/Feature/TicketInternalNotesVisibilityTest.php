<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TicketInternalNotesVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Ticket $ticket;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = $this->makeUser('customer');
        $agent = $this->makeUser('agent');

        $this->ticket = Ticket::create([
            'subject' => 'Printer offline',
            'description' => 'The office printer is not responding.',
            'priority' => 'medium',
            'status' => 'open',
            'user_id' => $this->customer->id,
        ]);

        $public = TicketReply::create(['ticket_id' => $this->ticket->id, 'user_id' => $agent->id, 'body' => 'Public reply']);
        $note = TicketReply::create(['ticket_id' => $this->ticket->id, 'user_id' => $agent->id, 'body' => 'Internal note', 'is_internal' => true]);
        TicketReply::create(['ticket_id' => $this->ticket->id, 'guest_name' => 'WatchTowerX', 'body' => 'Recovered: Back up.', 'is_internal' => true]);

        $this->attach(null, 'ticket.pdf');
        $this->attach($public, 'public.pdf');
        $this->attach($note, 'internal.pdf');
    }

    private function makeUser(string $role): User
    {
        Role::findOrCreate($role, 'web');

        $user = User::factory()->create(['role' => $role]);
        $user->syncRoles([$role]);

        return $user;
    }

    private function attach(?TicketReply $reply, string $name): void
    {
        TicketAttachment::create([
            'ticket_id' => $this->ticket->id,
            'ticket_reply_id' => $reply?->id,
            'original_name' => $name,
            'path' => "tickets/{$name}",
            'mime_type' => 'application/pdf',
            'size' => 1024,
        ]);
    }

    public function test_customers_do_not_receive_internal_notes_events_or_their_attachments(): void
    {
        $this->actingAs($this->customer)
            ->get(route('tickets.show', $this->ticket))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('ticket.replies', 1)
                ->where('ticket.replies.0.body', 'Public reply')
                ->has('ticket.attachments', 2)
                ->where('ticket.attachments', fn ($attachments) => collect($attachments)->pluck('original_name')->sort()->values()->all() === ['public.pdf', 'ticket.pdf']));
    }

    public function test_staff_receive_every_note_event_and_attachment(): void
    {
        $this->actingAs($this->makeUser('agent'))
            ->get(route('tickets.show', $this->ticket))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('ticket.replies', 3)
                ->has('ticket.attachments', 3));
    }
}
