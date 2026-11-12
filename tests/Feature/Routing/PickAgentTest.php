<?php

namespace Tests\Feature\Routing;

use App\Models\Application;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketRouter;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PickAgentTest extends TestCase
{
    use RefreshDatabase;

    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->team = Team::create(['name' => 'Platform', 'color' => '#2563EB']);
    }

    private function member(string $role = 'agent', array $attributes = [], int $openTickets = 0): User
    {
        Role::findOrCreate($role, 'web');

        $user = User::factory()->create(['role' => $role, ...$attributes]);
        $user->syncRoles([$role]);
        $user->teams()->attach($this->team);

        for ($i = 0; $i < $openTickets; $i++) {
            $this->ticketFor($user);
        }

        return $user;
    }

    private function ticketFor(User $user, string $status = 'open'): Ticket
    {
        return Ticket::create([
            'subject' => 'Existing work',
            'description' => 'Already assigned',
            'priority' => 'medium',
            'status' => $status,
            'assigned_to' => $user->id,
        ]);
    }

    private function pick(?int $applicationId = null): ?User
    {
        return app(TicketRouter::class)->pickAgent($this->team, $applicationId);
    }

    public function test_the_member_with_the_fewest_open_tickets_is_picked(): void
    {
        $this->member(openTickets: 3);
        $lightest = $this->member(openTickets: 1);
        $this->member(openTickets: 2);

        $this->assertTrue($this->pick()->is($lightest));
    }

    public function test_resolved_and_closed_tickets_do_not_count_towards_load(): void
    {
        $busy = $this->member(openTickets: 1);
        $finished = $this->member();
        $this->ticketFor($finished, 'resolved');
        $this->ticketFor($finished, 'closed');
        $this->ticketFor($busy, 'pending');

        $this->assertTrue($this->pick()->is($finished));
    }

    public function test_ties_go_to_the_member_assigned_longest_ago(): void
    {
        $this->member(attributes: ['last_assigned_at' => now()->subHour()]);
        $longestAgo = $this->member(attributes: ['last_assigned_at' => now()->subDay()]);

        $this->assertTrue($this->pick()->is($longestAgo));
    }

    public function test_a_member_never_assigned_beats_one_assigned_before(): void
    {
        $this->member(attributes: ['last_assigned_at' => now()->subDay()]);
        $fresh = $this->member();

        $this->assertTrue($this->pick()->is($fresh));
    }

    public function test_members_supporting_the_application_are_preferred_even_when_busier(): void
    {
        $application = Application::create(['name' => 'CRM', 'slug' => 'crm', 'is_active' => true]);
        $this->member(openTickets: 0);
        $specialist = $this->member(openTickets: 4);
        $specialist->supportedApplications()->attach($application);

        $this->assertTrue($this->pick($application->id)->is($specialist));
    }

    public function test_falls_back_to_any_member_when_nobody_supports_the_application(): void
    {
        $application = Application::create(['name' => 'CRM', 'slug' => 'crm', 'is_active' => true]);
        $this->member(openTickets: 2);
        $lightest = $this->member(openTickets: 1);

        $this->assertTrue($this->pick($application->id)->is($lightest));
    }

    public function test_admins_are_eligible(): void
    {
        $this->member(openTickets: 2);
        $admin = $this->member('admin');

        $this->assertTrue($this->pick()->is($admin));
    }

    public function test_customers_in_a_team_are_never_picked(): void
    {
        $this->member('customer');

        $this->assertNull($this->pick());
    }

    public function test_unavailable_members_are_skipped(): void
    {
        $this->member(attributes: ['is_available' => false]);
        $available = $this->member(openTickets: 5);

        $this->assertTrue($this->pick()->is($available));
    }

    public function test_soft_deleted_members_are_skipped(): void
    {
        $this->member()->delete();

        $this->assertNull($this->pick());
    }

    public function test_members_of_other_teams_are_not_considered(): void
    {
        $outsider = User::factory()->create(['role' => 'agent']);
        $outsider->syncRoles(['agent']);
        $outsider->teams()->attach(Team::create(['name' => 'Billing', 'color' => '#16A34A']));

        $this->assertNull($this->pick());
    }

    public function test_eligible_roles_follow_config(): void
    {
        config(['tickets.auto_assign.eligible_roles' => ['agent']]);
        $this->member('admin');
        $agent = $this->member(openTickets: 3);

        $this->assertTrue($this->pick()->is($agent));
    }
}
