<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminUserTeamsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->admin->syncRoles(['admin']);
    }

    public function test_admin_can_create_a_user_in_several_teams(): void
    {
        $platform = Team::create(['name' => 'Platform', 'color' => '#2563EB']);
        $billing = Team::create(['name' => 'Billing', 'color' => '#16A34A']);

        $this->actingAs($this->admin)
            ->post(route('admin.users.store'), [
                'name' => 'Jane Agent',
                'email' => 'jane@example.com',
                'role' => 'agent',
                'team_ids' => [$platform->id, $billing->id],
                'password' => 'password-123',
            ])
            ->assertSessionHasNoErrors();

        $user = User::where('email', 'jane@example.com')->sole();

        $this->assertEqualsCanonicalizing([$platform->id, $billing->id], $user->teams()->pluck('teams.id')->all());
    }

    public function test_admin_can_replace_a_users_teams(): void
    {
        $platform = Team::create(['name' => 'Platform', 'color' => '#2563EB']);
        $billing = Team::create(['name' => 'Billing', 'color' => '#16A34A']);
        $agent = User::factory()->create(['role' => 'agent']);
        $agent->syncRoles(['agent']);
        $agent->teams()->attach($platform);

        $this->actingAs($this->admin)
            ->patch(route('admin.users.update', $agent), ['team_ids' => [$billing->id]])
            ->assertSessionHasNoErrors();

        $this->assertSame([$billing->id], $agent->teams()->pluck('teams.id')->all());
    }

    public function test_sending_an_empty_team_list_removes_all_teams(): void
    {
        $platform = Team::create(['name' => 'Platform', 'color' => '#2563EB']);
        $agent = User::factory()->create(['role' => 'agent']);
        $agent->teams()->attach($platform);

        $this->actingAs($this->admin)
            ->patch(route('admin.users.update', $agent), ['team_ids' => []])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, $agent->teams()->count());
    }

    public function test_updating_other_fields_leaves_teams_untouched(): void
    {
        $platform = Team::create(['name' => 'Platform', 'color' => '#2563EB']);
        $agent = User::factory()->create(['role' => 'agent']);
        $agent->teams()->attach($platform);

        $this->actingAs($this->admin)
            ->patch(route('admin.users.update', $agent), ['name' => 'Renamed'])
            ->assertSessionHasNoErrors();

        $this->assertSame([$platform->id], $agent->teams()->pluck('teams.id')->all());
    }

    public function test_unknown_team_ids_are_rejected(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);

        $this->actingAs($this->admin)
            ->patch(route('admin.users.update', $agent), ['team_ids' => [999]])
            ->assertSessionHasErrors('team_ids.0');
    }

    public function test_users_index_returns_each_users_teams(): void
    {
        $platform = Team::create(['name' => 'Platform', 'color' => '#2563EB']);
        $billing = Team::create(['name' => 'Billing', 'color' => '#16A34A']);
        $this->admin->teams()->attach([$platform->id, $billing->id]);

        $this->actingAs($this->admin)
            ->get(route('admin.users.index'))
            ->assertInertia(fn (Assert $page) => $page->has('users.data.0.teams', 2));
    }
}
