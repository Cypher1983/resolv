<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerPrioritySla;
use App\Models\Priority;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketSlaBreached;
use Carbon\CarbonImmutable;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CustomerPrioritySlaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
    }

    private function makeAdmin(): User
    {
        Role::findOrCreate('admin', 'web');

        $admin = User::factory()->create(['role' => 'admin']);
        $admin->syncRoles(['admin']);

        return $admin;
    }

    private function makeCustomer(): Customer
    {
        return Customer::create(['type' => 'company', 'name' => 'Acme Inc', 'is_active' => true]);
    }

    public function test_effective_sla_hours_falls_back_to_the_priority_default_without_an_override(): void
    {
        $priority = Priority::where('slug', 'high')->firstOrFail();
        $customer = $this->makeCustomer();

        $ticket = Ticket::create([
            'subject' => 'Test ticket',
            'description' => 'Something is broken',
            'priority' => $priority->slug,
            'status' => 'open',
            'customer_id' => $customer->id,
        ]);

        $this->assertSame($priority->time_to_resolve, $ticket->effectiveSlaHours());
    }

    public function test_effective_sla_hours_uses_the_customer_override_when_present(): void
    {
        $priority = Priority::where('slug', 'high')->firstOrFail();
        $customer = $this->makeCustomer();

        CustomerPrioritySla::create([
            'customer_id' => $customer->id,
            'priority_id' => $priority->id,
            'time_to_resolve' => 2,
        ]);

        $ticket = Ticket::create([
            'subject' => 'Test ticket',
            'description' => 'Something is broken',
            'priority' => $priority->slug,
            'status' => 'open',
            'customer_id' => $customer->id,
        ]);

        $this->assertSame(2, $ticket->effectiveSlaHours());
        $this->assertSame(2, $ticket->effective_sla_hours);
    }

    public function test_sla_breach_check_honours_the_customer_override(): void
    {
        Notification::fake();

        $priority = Priority::where('slug', 'low')->firstOrFail();
        $customer = $this->makeCustomer();

        CustomerPrioritySla::create([
            'customer_id' => $customer->id,
            'priority_id' => $priority->id,
            'time_to_resolve' => 1,
        ]);

        $admin = $this->makeAdmin();

        // Logged Monday 09:00 SAST with a 1 business-hour override; checked at 11:00 the same morning.
        $this->travelTo(CarbonImmutable::parse('2026-11-16 09:00', 'Africa/Johannesburg'));

        $ticket = Ticket::create([
            'subject' => 'Test ticket',
            'description' => 'Something is broken',
            'priority' => $priority->slug,
            'status' => 'open',
            'customer_id' => $customer->id,
        ]);

        $this->travelTo(CarbonImmutable::parse('2026-11-16 11:00', 'Africa/Johannesburg'));

        Artisan::call('tickets:check-sla-breaches');

        Notification::assertSentTo($admin, TicketSlaBreached::class);
        $this->assertNotNull($ticket->fresh()->sla_breached_at);
    }

    public function test_admin_can_set_a_customer_priority_sla_override(): void
    {
        $admin = $this->makeAdmin();
        $customer = $this->makeCustomer();
        $priority = Priority::where('slug', 'urgent')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.customers.update', $customer->id), [
                'type' => 'company',
                'name' => $customer->name,
                'is_active' => true,
                'priority_slas' => [
                    ['priority_id' => $priority->id, 'time_to_resolve' => 1],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('customer_priority_sla', [
            'customer_id' => $customer->id,
            'priority_id' => $priority->id,
            'time_to_resolve' => 1,
        ]);
    }

    public function test_admin_can_clear_a_customer_priority_sla_override(): void
    {
        $admin = $this->makeAdmin();
        $customer = $this->makeCustomer();
        $priority = Priority::where('slug', 'urgent')->firstOrFail();

        CustomerPrioritySla::create([
            'customer_id' => $customer->id,
            'priority_id' => $priority->id,
            'time_to_resolve' => 1,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.customers.update', $customer->id), [
                'type' => 'company',
                'name' => $customer->name,
                'is_active' => true,
                'priority_slas' => [
                    ['priority_id' => $priority->id, 'time_to_resolve' => null],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('customer_priority_sla', [
            'customer_id' => $customer->id,
            'priority_id' => $priority->id,
        ]);
    }
}
