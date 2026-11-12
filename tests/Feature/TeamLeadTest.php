<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamLeadTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->admin->syncRoles(['admin']);
        $this->team = Team::create(['name' => 'Support', 'color' => '#2563EB']);
    }

    private function update(array $leadIds)
    {
        return $this->actingAs($this->admin)->put(route('admin.teams.update', $this->team), [
            'name' => 'Support',
            'color' => '#2563EB',
            'lead_ids' => $leadIds,
        ]);
    }

    public function test_admin_can_mark_several_members_as_leads(): void
    {
        [$first, $second, $member] = User::factory()->count(3)->create();
        $this->team->users()->attach([$first->id, $second->id, $member->id]);

        $this->update([$first->id, $second->id])->assertSessionHasNoErrors();

        $this->assertEqualsCanonicalizing([$first->id, $second->id], $this->team->leads()->pluck('users.id')->all());
    }

    public function test_leads_not_in_the_list_are_demoted(): void
    {
        [$lead, $member] = User::factory()->count(2)->create();
        $this->team->users()->attach([$lead->id => ['is_lead' => true], $member->id => ['is_lead' => false]]);

        $this->update([$member->id])->assertSessionHasNoErrors();

        $this->assertSame([$member->id], $this->team->leads()->pluck('users.id')->all());
    }

    public function test_a_lead_must_be_a_member_of_the_team(): void
    {
        $outsider = User::factory()->create();

        $this->update([$outsider->id])->assertSessionHasErrors('lead_ids.0');

        $this->assertSame(0, $this->team->leads()->count());
    }

    public function test_saving_the_team_without_lead_ids_keeps_existing_leads(): void
    {
        $lead = User::factory()->create();
        $this->team->users()->attach($lead->id, ['is_lead' => true]);

        $this->actingAs($this->admin)->put(route('admin.teams.update', $this->team), [
            'name' => 'Support renamed',
            'color' => '#2563EB',
        ])->assertSessionHasNoErrors();

        $this->assertSame([$lead->id], $this->team->leads()->pluck('users.id')->all());
    }

    public function test_changing_a_users_teams_keeps_their_lead_flag_on_teams_they_stay_in(): void
    {
        $other = Team::create(['name' => 'Other', 'color' => '#000000']);
        $lead = User::factory()->create();
        $this->team->users()->attach($lead->id, ['is_lead' => true]);

        $lead->teams()->sync([$this->team->id, $other->id]);

        $this->assertSame([$lead->id], $this->team->leads()->pluck('users.id')->all());
        $this->assertSame(0, $other->leads()->count());
    }
}
