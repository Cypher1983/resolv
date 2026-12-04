<?php

namespace Tests\Feature;

use App\Models\Priority;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Category;
use App\Models\Team;
use App\Notifications\TicketAssigned;
use App\Notifications\TicketClosed;
use App\Notifications\TicketCreated;
use App\Notifications\TicketPriorityChanged;
use App\Notifications\TicketReopened;
use App\Notifications\TicketReplyPosted;
use App\Notifications\TicketUnassigned;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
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

    private function makeAdmin(): User
    {
        Role::findOrCreate('admin', 'web');

        $admin = User::factory()->create(['role' => 'admin']);
        $admin->syncRoles(['admin']);

        return $admin;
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

    public function test_unassigning_a_ticket_notifies_the_previous_assignee(): void
    {
        Notification::fake();

        $admin = $this->makeAgent();
        $agent = $this->makeAgent();
        $customer = $this->makeCustomer();
        $ticket = $this->makeTicket($customer, ['assigned_to' => $agent->id]);

        $this->actingAs($admin)
            ->patch(route('tickets.assign', $ticket), ['assigned_to' => null])
            ->assertRedirect();

        Notification::assertSentTo($agent, TicketUnassigned::class, function (TicketUnassigned $notification) use ($agent) {
            $mail = $notification->toMail($agent);

            return ! $notification->reassigned
                && $mail->subject === "Ticket unassigned: {$notification->ticket->reference_id}";
        });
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

    public function test_customer_reply_to_an_unassigned_ticket_notifies_the_available_team_members(): void
    {
        Notification::fake();

        $team = Team::create(['name' => 'Service Desk', 'color' => '#2563EB']);
        $available = $this->makeAgent();
        $away = $this->makeAgent();
        $away->update(['is_available' => false]);
        $team->users()->attach([$available->id, $away->id]);
        $customer = $this->makeCustomer();
        $ticket = $this->makeTicket($customer, ['team_id' => $team->id]);

        $this->actingAs($customer)
            ->post(route('tickets.replies.store', $ticket), ['body' => 'Any update?'])
            ->assertRedirect();

        Notification::assertSentTo($available, TicketReplyPosted::class);
        Notification::assertNotSentTo($away, TicketReplyPosted::class);
    }

    public function test_guest_reply_to_an_unassigned_ticket_without_a_team_notifies_admins(): void
    {
        Notification::fake();

        $admin = $this->makeAdmin();
        $ticket = Ticket::create([
            'subject' => 'Guest ticket',
            'description' => 'Something is broken',
            'priority' => 'medium',
            'status' => 'open',
            'guest_name' => 'Guest',
            'guest_email' => 'guest@example.com',
        ]);

        $this->post(URL::temporarySignedRoute('tickets.track.replies.store', now()->addHour(), ['ticket' => $ticket->id]), ['body' => 'Any update?'])
            ->assertRedirect();

        Notification::assertSentTo($admin, TicketReplyPosted::class);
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

    public function test_customer_reply_reopens_a_closed_ticket_and_notifies_the_assigned_agent(): void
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
        Notification::assertSentTo($agent, TicketReopened::class);
    }

    public function test_customer_reply_reopening_an_unassigned_ticket_notifies_admins(): void
    {
        Notification::fake();

        $admin = $this->makeAdmin();
        $customer = $this->makeCustomer();
        $ticket = $this->makeTicket($customer, [
            'status'    => 'resolved',
            'resolved_at' => now(),
        ]);

        $this->actingAs($customer)
            ->post(route('tickets.replies.store', $ticket), ['body' => 'This is still happening.'])
            ->assertRedirect();

        $this->assertSame('open', $ticket->fresh()->status);
        Notification::assertSentTo($admin, TicketReopened::class);
    }

    public function test_staff_reply_to_a_resolved_ticket_does_not_reopen_or_notify_reopening(): void
    {
        Notification::fake();

        $agent = $this->makeAgent();
        $customer = $this->makeCustomer();
        $ticket = $this->makeTicket($customer, [
            'assigned_to' => $agent->id,
            'status'      => 'resolved',
            'resolved_at' => now(),
        ]);

        $this->actingAs($agent)
            ->post(route('tickets.replies.store', $ticket), ['body' => 'Following up.'])
            ->assertRedirect();

        $this->assertSame('resolved', $ticket->fresh()->status);
        Notification::assertNotSentTo($agent, TicketReopened::class);
    }

    public function test_changing_priority_notifies_the_assigned_agent(): void
    {
        Notification::fake();

        $admin = $this->makeAdmin();
        $agent = $this->makeAgent();
        $customer = $this->makeCustomer();
        $ticket = $this->makeTicket($customer, [
            'assigned_to' => $agent->id,
            'priority'    => 'medium',
        ]);

        $this->actingAs($admin)
            ->patch(route('tickets.update', $ticket), ['priority' => 'urgent'])
            ->assertRedirect();

        $this->assertSame('urgent', $ticket->fresh()->priority);
        Notification::assertSentTo(
            $agent,
            TicketPriorityChanged::class,
            fn($notification) => $notification->previousPriority === 'medium' && $notification->newPriority === 'urgent',
        );
    }

    public function test_priority_changed_email_uses_the_priority_names(): void
    {
        Notification::fake();

        Priority::where('slug', 'urgent')->update(['name' => 'P1 Critical']);
        $agent = $this->makeAgent();
        $ticket = $this->makeTicket($this->makeCustomer(), ['assigned_to' => $agent->id, 'priority' => 'medium']);

        $this->actingAs($this->makeAdmin())
            ->patch(route('tickets.update', $ticket), ['priority' => 'urgent'])
            ->assertRedirect();

        Notification::assertSentTo($agent, TicketPriorityChanged::class, fn (TicketPriorityChanged $notification) => in_array(
            "The priority of ticket {$ticket->reference_id} changed from Medium to P1 Critical.",
            $notification->toMail($agent)->introLines,
        ));
    }

    public function test_updating_a_ticket_without_changing_priority_does_not_notify(): void
    {
        Notification::fake();

        $admin = $this->makeAdmin();
        $agent = $this->makeAgent();
        $customer = $this->makeCustomer();
        $ticket = $this->makeTicket($customer, [
            'assigned_to' => $agent->id,
            'priority'    => 'medium',
        ]);

        $this->actingAs($admin)
            ->patch(route('tickets.update', $ticket), ['subject' => 'Updated subject'])
            ->assertRedirect();

        Notification::assertNotSentTo($agent, TicketPriorityChanged::class);
    }

    public function test_creating_a_ticket_notifies_admins(): void
    {
        Notification::fake();

        $admin = $this->makeAdmin();
        $agent = $this->makeAgent();
        $customer = $this->makeCustomer();
        $category = Category::create([
            'name' => 'General Support',
            'color' => '#2563EB',
            'description' => 'General questions',
        ]);

        $this->actingAs($customer)
            ->post(route('tickets.store'), [
                'subject'     => 'Cannot log in',
                'description' => 'I get an error on the login page.',
                'category_id' => $category->id,
            ])
            ->assertRedirect();

        Notification::assertSentTo($admin, TicketCreated::class);
        Notification::assertNotSentTo($agent, TicketCreated::class);
    }

    public function test_creating_a_guest_ticket_notifies_admins(): void
    {
        Notification::fake();

        $admin = $this->makeAdmin();
        $category = Category::create([
            'name' => 'Billing',
            'color' => '#2563EB',
            'description' => 'Billing questions',
        ]);

        $this->post(route('guest.tickets.store'), [
            'name'        => 'Jane Visitor',
            'email'       => 'jane@example.com',
            'subject'     => 'Need help with invoice',
            'description' => 'Please see the attached documents.',
            'category_id' => $category->id,
        ])->assertRedirectContains('/submitted');

        Notification::assertSentTo($admin, TicketCreated::class);
    }

    public function test_creating_a_ticket_notifies_the_responsible_team_when_it_is_left_in_the_queue(): void
    {
        Notification::fake();
        config(['tickets.auto_assign.enabled' => false]);

        $team = Team::create(['name' => 'Platform Team', 'color' => '#2563EB']);
        $teamMember = $this->makeAgent();
        $teamMember->teams()->attach($team);

        $customer = $this->makeCustomer();
        $category = Category::create([
            'name' => 'Bug',
            'color' => '#DC2626',
            'description' => 'Bug reports',
            'team_id' => $team->id,
        ]);

        $this->actingAs($customer)
            ->post(route('tickets.store'), [
                'subject'     => 'Something is broken',
                'description' => 'The dashboard throws an error.',
                'category_id' => $category->id,
            ])
            ->assertRedirect();

        Notification::assertSentTo($teamMember, TicketCreated::class);
    }

    public function test_creating_a_ticket_does_not_double_notify_a_team_member_who_is_also_an_admin(): void
    {
        Notification::fake();

        $team = Team::create(['name' => 'Platform Team', 'color' => '#2563EB']);
        $admin = $this->makeAdmin();
        $admin->teams()->attach($team);

        $customer = $this->makeCustomer();
        $category = Category::create([
            'name' => 'Bug',
            'color' => '#DC2626',
            'description' => 'Bug reports',
            'team_id' => $team->id,
        ]);

        $this->actingAs($customer)
            ->post(route('tickets.store'), [
                'subject'     => 'Something is broken',
                'description' => 'The dashboard throws an error.',
                'category_id' => $category->id,
            ])
            ->assertRedirect();

        Notification::assertSentToTimes($admin, TicketCreated::class, 1);
    }
}
