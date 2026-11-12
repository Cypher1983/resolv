<?php

namespace Tests\Feature\Routing;

use App\Models\Category;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketAssigned;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ReRouteOnUpdateTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private Team $billing;

    private Category $billingCategory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        Notification::fake();

        $this->staff = User::factory()->create(['role' => 'admin']);
        $this->staff->syncRoles(['admin']);

        $this->billing = Team::create(['name' => 'Billing', 'color' => '#16A34A']);
        $this->billingCategory = Category::create(['name' => 'Invoices', 'color' => '#16A34A', 'team_id' => $this->billing->id]);
    }

    private function agentIn(Team $team): User
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $agent->syncRoles(['agent']);
        $agent->teams()->attach($team);

        return $agent;
    }

    private function ticket(array $attributes = []): Ticket
    {
        return Ticket::create(array_merge([
            'subject' => 'Wrong category',
            'description' => 'Filed under the wrong category.',
            'priority' => 'medium',
            'status' => 'open',
        ], $attributes));
    }

    public function test_unassigned_ticket_is_routed_when_its_category_changes(): void
    {
        $agent = $this->agentIn($this->billing);
        $ticket = $this->ticket();

        $this->actingAs($this->staff)
            ->patch(route('tickets.update', $ticket), ['category_id' => $this->billingCategory->id])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame($this->billing->id, $ticket->team_id);
        $this->assertSame($agent->id, $ticket->assigned_to);
        Notification::assertSentTo($agent, TicketAssigned::class);
    }

    public function test_assigned_ticket_keeps_its_assignee_when_its_category_changes(): void
    {
        $this->agentIn($this->billing);
        $owner = $this->agentIn(Team::create(['name' => 'Platform', 'color' => '#2563EB']));
        $ticket = $this->ticket(['assigned_to' => $owner->id]);

        $this->actingAs($this->staff)
            ->patch(route('tickets.update', $ticket), ['category_id' => $this->billingCategory->id])
            ->assertRedirect();

        $this->assertSame($owner->id, $ticket->fresh()->assigned_to);
        Notification::assertNothingSent();
    }

    public function test_unrelated_edits_do_not_trigger_routing(): void
    {
        $this->agentIn($this->billing);
        $ticket = $this->ticket(['category_id' => $this->billingCategory->id]);

        $this->actingAs($this->staff)
            ->patch(route('tickets.update', $ticket), ['subject' => 'Clearer subject'])
            ->assertRedirect();

        $this->assertNull($ticket->fresh()->assigned_to);
    }
}
