<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TicketAssignPickerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
    }

    private function agent(string $name, array $attributes = []): User
    {
        $agent = User::factory()->create(['role' => 'agent', 'name' => $name, ...$attributes]);
        $agent->syncRoles(['agent']);

        return $agent;
    }

    private function ticket(array $attributes = []): Ticket
    {
        return Ticket::create(array_merge([
            'subject' => 'Picker',
            'description' => 'Who takes this?',
            'priority' => 'medium',
            'status' => 'open',
        ], $attributes));
    }

    public function test_assign_picker_includes_workload_availability_and_teams(): void
    {
        $team = Team::create(['name' => 'Platform', 'color' => '#2563EB']);
        $busy = $this->agent('Busy Bee', ['is_available' => false]);
        $busy->teams()->attach($team);
        $this->ticket(['assigned_to' => $busy->id]);
        $this->ticket(['assigned_to' => $busy->id, 'status' => 'pending']);
        $this->ticket(['assigned_to' => $busy->id, 'status' => 'closed']);

        $this->actingAs($busy)
            ->get(route('tickets.show', $this->ticket()))
            ->assertInertia(fn (Assert $page) => $page
                ->where('agents.0.name', 'Busy Bee')
                ->where('agents.0.open_tickets_count', 2)
                ->where('agents.0.is_available', false)
                ->where('agents.0.team_ids', [$team->id]));
    }

    public function test_agent_can_assign_a_ticket_to_themselves(): void
    {
        $agent = $this->agent('Self Starter');
        $ticket = $this->ticket();

        $this->actingAs($agent)
            ->patch(route('tickets.assign', $ticket), ['assigned_to' => $agent->id])
            ->assertRedirect();

        $this->assertSame($agent->id, $ticket->fresh()->assigned_to);
    }

    public function test_manual_assignment_updates_last_assigned_at(): void
    {
        $agent = $this->agent('Manual Pick');
        $this->assertNull($agent->last_assigned_at);

        $this->actingAs($agent)
            ->patch(route('tickets.assign', $this->ticket()), ['assigned_to' => $agent->id]);

        $this->assertNotNull($agent->fresh()->last_assigned_at);
    }

    public function test_a_ticket_cannot_be_assigned_to_a_customer(): void
    {
        $agent = $this->agent('Sarah');
        Role::findOrCreate('customer', 'web');
        $customer = User::factory()->create(['role' => 'customer']);
        $customer->syncRoles(['customer']);
        $ticket = $this->ticket(['assigned_to' => $agent->id]);

        $this->actingAs($agent)
            ->patch(route('tickets.assign', $ticket), ['assigned_to' => $customer->id])
            ->assertSessionHasErrors('assigned_to');

        $this->assertSame($agent->id, $ticket->fresh()->assigned_to);
    }
}
