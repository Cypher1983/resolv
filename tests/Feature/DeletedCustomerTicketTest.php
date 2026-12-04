<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerPrioritySla;
use App\Models\Priority;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DeletedCustomerTicketTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Ticket $ticket;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);

        Role::findOrCreate('admin', 'web');
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->admin->syncRoles(['admin']);

        $priority = Priority::where('slug', 'high')->firstOrFail();
        $customer = Customer::create(['type' => 'company', 'name' => 'Acme Inc', 'is_active' => true]);

        CustomerPrioritySla::create([
            'customer_id' => $customer->id,
            'priority_id' => $priority->id,
            'time_to_resolve' => 2,
        ]);

        $this->ticket = Ticket::create([
            'subject' => 'Test ticket',
            'description' => 'Something is broken',
            'priority' => $priority->slug,
            'status' => 'open',
            'customer_id' => $customer->id,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.customers.destroy', $customer))
            ->assertRedirect();

        $this->assertSoftDeleted($customer);
    }

    public function test_ticket_list_still_loads_and_shows_the_deleted_customer(): void
    {
        $this->actingAs($this->admin)
            ->get(route('tickets.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('tickets.data.0.customer.name', 'Acme Inc'));
    }

    public function test_ticket_page_still_loads_and_shows_the_deleted_customer(): void
    {
        $this->actingAs($this->admin)
            ->get(route('tickets.show', $this->ticket))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('ticket.customer.name', 'Acme Inc'));
    }

    public function test_ticket_keeps_the_deleted_customers_sla_target(): void
    {
        $this->assertSame(2, $this->ticket->fresh()->effectiveSlaHours());
    }
}
