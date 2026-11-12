<?php

namespace Tests\Feature\Routing;

use App\Models\Application;
use App\Models\Category;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketRouter;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class RoutingActivityTest extends TestCase
{
    use RefreshDatabase;

    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->team = Team::create(['name' => 'Platform', 'color' => '#2563EB']);
    }

    private function agent(): User
    {
        $agent = User::factory()->create(['role' => 'agent', 'name' => 'Sam Agent']);
        $agent->syncRoles(['agent']);
        $agent->teams()->attach($this->team);

        return $agent;
    }

    private function routeTicket(array $attributes = []): Ticket
    {
        $ticket = Ticket::create(array_merge([
            'subject' => 'Routing',
            'description' => 'Route me',
            'priority' => 'medium',
            'status' => 'open',
            'category_id' => Category::create(['name' => 'Bug', 'color' => '#DC2626', 'team_id' => $this->team->id])->id,
        ], $attributes));

        app(TicketRouter::class)->route($ticket);

        return $ticket;
    }

    private function routedEntry(Ticket $ticket): Activity
    {
        return Activity::where('subject_id', $ticket->id)->where('event', 'routed')->sole();
    }

    public function test_assignment_by_load_is_logged_as_a_system_action(): void
    {
        $this->agent();

        $entry = $this->routedEntry($this->routeTicket());

        $this->assertNull($entry->causer_id);
        $this->assertSame('Platform', $entry->getProperty('team'));
        $this->assertSame('Sam Agent', $entry->getProperty('assignee'));
        $this->assertSame('Fewest open tickets in the team (0)', $entry->getProperty('reason'));
    }

    public function test_application_specialists_are_explained(): void
    {
        $application = Application::create(['name' => 'CRM', 'slug' => 'crm', 'is_active' => true]);
        $this->agent()->supportedApplications()->attach($application);

        $entry = $this->routedEntry($this->routeTicket(['application_id' => $application->id]));

        $this->assertSame('Supports CRM; 0 open ticket(s)', $entry->getProperty('reason'));
    }

    public function test_queueing_without_an_available_agent_is_explained(): void
    {
        $entry = $this->routedEntry($this->routeTicket());

        $this->assertNull($entry->getProperty('assignee'));
        $this->assertSame('No available agent in the team; left in the team queue', $entry->getProperty('reason'));
    }

    public function test_routing_does_not_add_a_field_edit_entry(): void
    {
        $this->agent();

        $ticket = $this->routeTicket();

        $this->assertFalse(Activity::where('subject_id', $ticket->id)->where('event', 'updated')->exists());
    }

    public function test_staff_see_the_routing_details_on_the_ticket(): void
    {
        $agent = $this->agent();
        $ticket = $this->routeTicket();

        $this->actingAs($agent)
            ->get(route('tickets.show', $ticket))
            ->assertInertia(fn (Assert $page) => $page
                ->where('activity.0.event', 'routed')
                ->where('activity.0.causer', null)
                ->where('activity.0.routing.assignee', 'Sam Agent')
                ->where('activity.0.routing.team', 'Platform'));
    }
}
