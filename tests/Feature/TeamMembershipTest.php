<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TeamMembershipTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
    }

    private function makeUser(string $role): User
    {
        Role::findOrCreate($role, 'web');

        $user = User::factory()->create(['role' => $role]);
        $user->syncRoles([$role]);

        return $user;
    }

    public function test_a_user_can_belong_to_several_teams(): void
    {
        $agent = $this->makeUser('agent');
        $platform = Team::create(['name' => 'Platform', 'color' => '#2563EB']);
        $billing = Team::create(['name' => 'Billing', 'color' => '#16A34A']);

        $agent->teams()->attach([$platform->id, $billing->id]);

        $this->assertEqualsCanonicalizing(['Platform', 'Billing'], $agent->teams()->pluck('name')->all());
        $this->assertTrue($platform->users->contains($agent));
        $this->assertTrue($billing->users->contains($agent));
    }

    public function test_team_members_exclude_soft_deleted_users(): void
    {
        $team = Team::create(['name' => 'Platform', 'color' => '#2563EB']);
        $active = $this->makeUser('agent');
        $removed = $this->makeUser('agent');
        $team->users()->attach([$active->id, $removed->id]);

        $removed->delete();

        $this->assertSame([$active->id], $team->users()->pluck('users.id')->all());
    }

    public function test_deleting_a_team_removes_its_memberships_but_keeps_other_teams(): void
    {
        $admin = $this->makeUser('admin');
        $agent = $this->makeUser('agent');
        $platform = Team::create(['name' => 'Platform', 'color' => '#2563EB']);
        $billing = Team::create(['name' => 'Billing', 'color' => '#16A34A']);
        $agent->teams()->attach([$platform->id, $billing->id]);

        $this->actingAs($admin)
            ->delete(route('admin.teams.destroy', $platform))
            ->assertRedirect();

        $this->assertDatabaseMissing('team_user', ['team_id' => $platform->id]);
        $this->assertSame([$billing->id], $agent->teams()->pluck('teams.id')->all());
    }

    public function test_users_list_can_be_filtered_by_any_team_a_user_belongs_to(): void
    {
        $admin = $this->makeUser('admin');
        $member = $this->makeUser('agent');
        $outsider = $this->makeUser('agent');
        $platform = Team::create(['name' => 'Platform', 'color' => '#2563EB']);
        $billing = Team::create(['name' => 'Billing', 'color' => '#16A34A']);
        $member->teams()->attach([$platform->id, $billing->id]);
        $outsider->teams()->attach($platform);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['team' => $billing->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 1)
                ->where('users.data.0.id', $member->id));
    }

    public function test_teams_admin_lists_members_and_applications(): void
    {
        $admin = $this->makeUser('admin');
        $team = Team::create(['name' => 'Platform', 'color' => '#2563EB']);
        $away = $this->makeUser('agent');
        $away->update(['name' => 'Away Agent', 'is_available' => false]);
        $team->users()->attach($away);
        Application::create(['name' => 'CRM', 'slug' => 'crm', 'is_active' => true, 'team_id' => $team->id]);

        $this->actingAs($admin)
            ->get(route('admin.teams.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('teams.0.users.0.name', 'Away Agent')
                ->where('teams.0.users.0.is_available', false)
                ->where('teams.0.applications.0.name', 'CRM'));
    }
}
