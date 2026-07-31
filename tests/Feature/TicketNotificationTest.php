<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketAssigned;
use App\Notifications\TicketClosed;
use App\Notifications\TicketReplyPosted;
use App\Notifications\TicketUnassigned;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TicketNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
    }

    private function makeAgent(): User
    {
        Role::findOrCreate('agent', 'web');

        $agent = User::factory()->create(['role' => 'agent']);
        $agent->syncRoles(['agent']);

        return $agent;
    }

    private function makeCustomer(): User
    {
        Role::findOrCreate('customer', 'web');

        $customer = User::factory()->create(['role' => 'customer']);
        $customer->syncRoles(['customer']);

        return $customer;
    }

    private function makeTicket(User $customer, array $overrides = []): Ticket
    {
        return Ticket::create(array_merge([
            'subject'     => 'Test ticket',
            'description' => 'Something is broken',
            'priority'    => 'medium',
            'status'      => 'open',
            'user_id'     => $customer->id,
        ], $overrides));
    }

    public function test_assigning_a_ticket_notifies_the_new_agent(): void
    {
        Notification::fake();

        $admin = $this->makeAgent();
        $agent = $this->makeAgent();
        $customer = $this->makeCustomer();
        $ticket = $this->makeTicket($customer);

        $this->actingAs($admin)
            ->patch(route('tickets.assign', $ticket), ['assigned_to' => $agent->id])
            ->assertRedirect();

        Notification::assertSentTo($agent, TicketAssigned::class);
    }

    public function test_reassigning_a_ticket_notifies_both_the_new_and_previous_assignee(): void
    {
        Notification::fake();

        $admin = $this->makeAgent();
        $firstAgent = $this->makeAgent();
        $secondAgent = $this->makeAgent();
        $customer = $this->makeCustomer();
        $ticket = $this->makeTicket($customer, ['assigned_to' => $firstAgent->id]);

        $this->actingAs($admin)
            ->patch(route('tickets.assign', $ticket), ['assigned_to' => $secondAgent->id])
            ->assertRedirect();

        Notification::assertSentTo($secondAgent, TicketAssigned::class);
        Notification::assertNotSentTo($firstAgent, TicketAssigned::class);
        Notification::assertSentTo($firstAgent, TicketUnassigned::class);
        Notification::assertNotSentTo($secondAgent, TicketUnassigned::class);
    }

    public function test_assigning_a_previously_unassigned_ticket_does_not_send_unassigned_notice(): void
    {
        Notification::fake();

        $admin = $this->makeAgent();
        $agent = $this->makeAgent();
        $customer = $this->makeCustomer();
        $ticket = $this->makeTicket($customer);

        $this->actingAs($admin)
            ->patch(route('tickets.assign', $ticket), ['assigned_to' => $agent->id])
            ->assertRedirect();

        Notification::assertNotSentTo($agent, TicketUnassigned::class);
    }

    public function test_closing_a_ticket_notifies_the_requester(): void
    {
        Notification::fake();

        $admin = $this->makeAgent();
        $customer = $this->makeCustomer();
        $ticket = $this->makeTicket($customer);

        $this->actingAs($admin)
            ->patch(route('tickets.status', $ticket), ['status' => 'closed'])
            ->assertRedirect();

        Notification::assertSentTo($customer, TicketClosed::class);
    }

    public function test_staff_reply_notifies_the_requester(): void
    {
        Notification::fake();

        $agent = $this->makeAgent();
        $customer = $this->makeCustomer();
        $ticket = $this->makeTicket($customer, ['assigned_to' => $agent->id]);

        $this->actingAs($agent)
            ->post(route('tickets.replies.store', $ticket), ['body' => 'We are looking into this.'])
            ->assertRedirect();

        Notification::assertSentTo($customer, TicketReplyPosted::class);
    }

    public function test_customer_reply_notifies_the_assigned_agent(): void
    {
        Notification::fake();

        $agent = $this->makeAgent();
        $customer = $this->makeCustomer();
        $ticket = $this->makeTicket($customer, ['assigned_to' => $agent->id]);

        $this->actingAs($customer)
            ->post(route('tickets.replies.store', $ticket), ['body' => 'Any update?'])
            ->assertRedirect();

        Notification::assertSentTo($agent, TicketReplyPosted::class);
    }

    public function test_internal_note_notifies_the_assigned_agent_but_not_the_requester(): void
    {
        Notification::fake();

        $author = $this->makeAgent();
        $assignedAgent = $this->makeAgent();
        $customer = $this->makeCustomer();
        $ticket = $this->makeTicket($customer, ['assigned_to' => $assignedAgent->id]);

        $this->actingAs($author)
            ->post(route('tickets.replies.store', $ticket), [
                'body' => 'Internal note for the team.',
                'is_internal' => true,
            ])
            ->assertRedirect();

        Notification::assertSentTo($assignedAgent, TicketReplyPosted::class);
        Notification::assertNotSentTo($customer, TicketReplyPosted::class);

        $this->assertDatabaseHas('ticket_replies', [
            'ticket_id'   => $ticket->id,
            'is_internal' => true,
        ]);
    }

    public function test_internal_note_does_not_notify_the_author_when_they_are_the_assignee(): void
    {
        Notification::fake();

        $agent = $this->makeAgent();
        $customer = $this->makeCustomer();
        $ticket = $this->makeTicket($customer, ['assigned_to' => $agent->id]);

        $this->actingAs($agent)
            ->post(route('tickets.replies.store', $ticket), [
                'body' => 'Note to self.',
                'is_internal' => true,
            ])
            ->assertRedirect();

        Notification::assertNothingSent();
    }

    public function test_customer_reply_reopens_a_closed_ticket(): void
    {
        Notification::fake();

        $agent = $this->makeAgent();
        $customer = $this->makeCustomer();
        $ticket = $this->makeTicket($customer, [
            'assigned_to' => $agent->id,
            'status'      => 'closed',
            'closed_at'   => now(),
        ]);

        $this->actingAs($customer)
            ->post(route('tickets.replies.store', $ticket), ['body' => 'This is still happening.'])
            ->assertRedirect();

        $this->assertSame('open', $ticket->fresh()->status);
    }
}
