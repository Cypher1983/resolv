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

class TicketQueueTest extends TestCase
{
    use RefreshDatabase;

    private User $agent;

    private Team $myTeam;

    private Team $otherTeam;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);

        $this->agent = User::factory()->create(['role' => 'agent']);
        $this->agent->syncRoles(['agent']);

        $this->myTeam = Team::create(['name' => 'Platform', 'color' => '#2563EB']);
        $this->otherTeam = Team::create(['name' => 'Billing', 'color' => '#16A34A']);
        $this->agent->teams()->attach($this->myTeam);
    }

    private function ticket(string $subject, array $attributes = []): Ticket
    {
        return Ticket::create(array_merge([
            'subject' => $subject,
            'description' => 'Queue test',
            'priority' => 'medium',
            'status' => 'open',
        ], $attributes));
    }

    private function subjects(array $query): array
    {
        $subjects = [];

        $this->actingAs($this->agent)
            ->get(route('tickets.index', $query))
            ->assertInertia(function (Assert $page) use (&$subjects) {
                $subjects = collect($page->toArray()['props']['tickets']['data'])->pluck('subject')->sort()->values()->all();
            });

        return $subjects;
    }

    private function seedQueues(): void
    {
        $this->ticket('Mine', ['assigned_to' => $this->agent->id, 'team_id' => $this->myTeam->id]);
        $this->ticket('Team unassigned', ['team_id' => $this->myTeam->id]);
        $this->ticket('Other team', ['team_id' => $this->otherTeam->id]);
        $this->ticket('Nowhere');
        $this->ticket('Mine closed', ['assigned_to' => $this->agent->id, 'status' => 'closed']);
    }

    public function test_mine_queue_lists_tickets_assigned_to_me(): void
    {
        $this->seedQueues();

        $this->assertSame(['Mine', 'Mine closed'], $this->subjects(['queue' => 'mine']));
    }

    public function test_team_queue_lists_tickets_owned_by_any_of_my_teams(): void
    {
        $this->seedQueues();
        $this->agent->teams()->attach($this->otherTeam);

        $this->assertSame(['Mine', 'Other team', 'Team unassigned'], $this->subjects(['queue' => 'team']));
    }

    public function test_unassigned_queue_lists_tickets_without_an_assignee(): void
    {
        $this->seedQueues();

        $this->assertSame(['Nowhere', 'Other team', 'Team unassigned'], $this->subjects(['queue' => 'unassigned']));
    }

    public function test_team_filter_limits_to_one_team(): void
    {
        $this->seedQueues();

        $this->assertSame(['Other team'], $this->subjects(['team_id' => $this->otherTeam->id]));
    }

    public function test_queue_counts_only_include_active_tickets(): void
    {
        $this->seedQueues();
        $this->ticket('Team pending', ['team_id' => $this->myTeam->id, 'status' => 'pending']);

        $this->actingAs($this->agent)
            ->get(route('tickets.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('queueCounts.mine', 1)
                ->where('queueCounts.team', 3)
                ->where('queueCounts.unassigned', 4)
                ->has('teams', 2));
    }

    public function test_customers_cannot_use_queues_or_see_team_data(): void
    {
        Role::findOrCreate('customer', 'web');
        $customer = User::factory()->create(['role' => 'customer']);
        $customer->syncRoles(['customer']);
        $this->ticket('My request', ['user_id' => $customer->id]);

        $this->actingAs($customer)
            ->get(route('tickets.index', ['queue' => 'unassigned']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('tickets.data', 1)
                ->where('queueCounts', [])
                ->where('teams', []));
    }
}
