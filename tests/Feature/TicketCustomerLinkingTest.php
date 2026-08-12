<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TicketCustomerLinkingTest extends TestCase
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

    private function makeTicket(array $overrides = []): Ticket
    {
        return Ticket::create(array_merge([
            'subject' => 'Test ticket',
            'description' => 'Something is broken',
            'priority' => 'medium',
            'status' => 'open',
            'guest_name' => 'Guest',
            'guest_email' => 'guest@example.test',
        ], $overrides));
    }

    public function test_staff_can_link_a_customer_to_a_ticket(): void
    {
        $agent = $this->makeAgent();
        $ticket = $this->makeTicket();
        $customer = Customer::create(['type' => 'company', 'name' => 'Acme Inc', 'is_active' => true]);

        $this->actingAs($agent)
            ->post(route('tickets.customer.link', $ticket->id), ['customer_id' => $customer->id])
            ->assertRedirect();

        $this->assertSame($customer->id, $ticket->fresh()->customer_id);
    }

    public function test_linking_a_new_customer_replaces_the_previous_one(): void
    {
        $agent = $this->makeAgent();
        $customerA = Customer::create(['type' => 'company', 'name' => 'Acme Inc', 'is_active' => true]);
        $customerB = Customer::create(['type' => 'company', 'name' => 'Globex Inc', 'is_active' => true]);
        $ticket = $this->makeTicket(['customer_id' => $customerA->id]);

        $this->actingAs($agent)
            ->post(route('tickets.customer.link', $ticket->id), ['customer_id' => $customerB->id])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame($customerB->id, $ticket->customer_id);
    }

    public function test_staff_can_unlink_a_customer_from_a_ticket(): void
    {
        $agent = $this->makeAgent();
        $customer = Customer::create(['type' => 'company', 'name' => 'Acme Inc', 'is_active' => true]);
        $ticket = $this->makeTicket(['customer_id' => $customer->id]);

        $this->actingAs($agent)
            ->delete(route('tickets.customer.unlink', $ticket->id))
            ->assertRedirect();

        $this->assertNull($ticket->fresh()->customer_id);
    }

    public function test_guest_ticket_auto_links_customer_via_matching_contact_email(): void
    {
        $customer = Customer::create(['type' => 'company', 'name' => 'Acme Inc', 'is_active' => true]);
        CustomerContact::create([
            'customer_id' => $customer->id,
            'name' => 'Jane Contact',
            'email' => 'jane@acme.test',
            'is_default' => true,
            'can_view_all_tickets' => false,
        ]);

        $this->post(route('guest.tickets.store'), [
            'name' => 'Jane Contact',
            'email' => 'jane@acme.test',
            'subject' => 'Need help',
            'description' => 'Something is broken',
        ])->assertRedirect();

        $ticket = Ticket::where('guest_email', 'jane@acme.test')->firstOrFail();
        $this->assertSame($customer->id, $ticket->customer_id);
    }

    public function test_claiming_guest_tickets_does_not_override_an_already_linked_customer(): void
    {
        $manuallyLinked = Customer::create(['type' => 'company', 'name' => 'Acme Inc', 'is_active' => true]);
        $matchedByEmail = Customer::create(['type' => 'company', 'name' => 'Globex Inc', 'email' => 'shared@example.test', 'is_active' => true]);

        $ticket = $this->makeTicket([
            'guest_email' => 'shared@example.test',
            'customer_id' => $manuallyLinked->id,
        ]);

        $user = User::factory()->create(['email' => 'shared@example.test']);
        $user->claimGuestTickets();

        $this->assertSame($manuallyLinked->id, $ticket->fresh()->customer_id);
    }
}
