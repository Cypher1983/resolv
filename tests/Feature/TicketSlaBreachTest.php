<?php

namespace Tests\Feature;

use App\Models\BusinessHour;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketSlaBreached;
use App\Services\SlaClock;
use Carbon\CarbonImmutable;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TicketSlaBreachTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);

        // These scenarios are about breach handling, not business hours: run the clock 24/7 at a fixed time.
        BusinessHour::query()->update(['is_open' => true, 'opens_at' => '00:00', 'closes_at' => '24:00']);
        $this->travelTo(CarbonImmutable::parse('2026-11-16 12:00', 'Africa/Johannesburg'));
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
        $ticket = Ticket::create(array_merge([
            'subject'     => 'Test ticket',
            'description' => 'Something is broken',
            'priority'    => 'urgent',
            'status'      => 'open',
            'user_id'     => $customer->id,
        ], $overrides));

        if (array_key_exists('created_at', $overrides)) {
            $ticket->forceFill(['created_at' => $overrides['created_at']]);
            (new SlaClock)->recalculate($ticket);
            $ticket->save();
        }

        return $ticket;
    }

    public function test_it_notifies_the_assigned_agent_for_a_breached_ticket(): void
    {
        Notification::fake();

        $agent = $this->makeAgent();
        $customer = $this->makeCustomer();
        $ticket = $this->makeTicket($customer, [
            'assigned_to' => $agent->id,
            'created_at'  => now()->subHours(6),
        ]);

        Artisan::call('tickets:check-sla-breaches');

        Notification::assertSentTo($agent, TicketSlaBreached::class);
        $this->assertNotNull($ticket->fresh()->sla_breached_at);
    }

    public function test_it_does_not_notify_for_a_ticket_still_within_sla(): void
    {
        Notification::fake();

        $agent = $this->makeAgent();
        $customer = $this->makeCustomer();
        $ticket = $this->makeTicket($customer, [
            'assigned_to' => $agent->id,
            'created_at'  => now()->subHour(),
        ]);

        Artisan::call('tickets:check-sla-breaches');

        Notification::assertNothingSent();
        $this->assertNull($ticket->fresh()->sla_breached_at);
    }

    public function test_it_notifies_admins_when_a_breached_ticket_is_unassigned(): void
    {
        Notification::fake();

        $admin = $this->makeAdmin();
        $customer = $this->makeCustomer();
        $this->makeTicket($customer, [
            'created_at' => now()->subHours(6),
        ]);

        Artisan::call('tickets:check-sla-breaches');

        Notification::assertSentTo($admin, TicketSlaBreached::class);
    }

    public function test_it_does_not_renotify_a_ticket_already_marked_as_breached(): void
    {
        Notification::fake();

        $agent = $this->makeAgent();
        $customer = $this->makeCustomer();
        $this->makeTicket($customer, [
            'assigned_to'     => $agent->id,
            'created_at'      => now()->subHours(6),
            'sla_breached_at' => now()->subHour(),
        ]);

        Artisan::call('tickets:check-sla-breaches');

        Notification::assertNothingSent();
    }

    public function test_it_ignores_resolved_and_closed_tickets(): void
    {
        Notification::fake();

        $agent = $this->makeAgent();
        $customer = $this->makeCustomer();
        $this->makeTicket($customer, [
            'assigned_to' => $agent->id,
            'status'      => 'resolved',
            'resolved_at' => now(),
            'created_at'  => now()->subHours(6),
        ]);

        Artisan::call('tickets:check-sla-breaches');

        Notification::assertNothingSent();
    }
}
