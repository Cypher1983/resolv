<?php

namespace Tests\Feature\Reports;

use App\Models\Customer;
use App\Models\Team;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ReportControllerTest extends TestCase
{
    use RefreshDatabase, ReportTestHelpers;

    private Team $platform;

    private Team $billing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->travelTo(CarbonImmutable::parse('2026-11-20 12:00', 'Africa/Johannesburg'));

        $this->platform = Team::create(['name' => 'Platform', 'color' => '#2563EB']);
        $this->billing = Team::create(['name' => 'Billing', 'color' => '#16A34A']);
        $this->finished('2026-11-10 10:00', true, 60, ['team_id' => $this->platform->id]);
        $this->finished('2026-11-11 10:00', false, 600, ['team_id' => $this->billing->id]);
    }

    private function user(string $role, ?Team $team = null): User
    {
        Role::findOrCreate($role, 'web');
        $user = User::factory()->create(['role' => $role]);
        $user->syncRoles([$role]);
        $team?->users()->attach($user);

        return $user;
    }

    public function test_admin_sees_all_teams_for_the_current_month_by_default(): void
    {
        $this->actingAs($this->user('admin'))
            ->get(route('reports.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Index')
                ->where('filters.from', '2026-11-01')
                ->where('filters.to', '2026-11-20')
                ->where('summary.resolved', 2)
                ->where('summary.compliance', 50)
                ->where('isTeamScoped', false)
                ->has('options.teams', 2)
                ->has('trend')
                ->has('byTeam', 2));
    }

    public function test_agents_only_see_their_own_teams(): void
    {
        $this->actingAs($this->user('agent', $this->platform))
            ->get(route('reports.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.resolved', 1)
                ->where('summary.compliance', 100)
                ->where('isTeamScoped', true)
                ->has('options.teams', 1)
                ->where('options.teams.0.name', 'Platform'));
    }

    public function test_agents_are_only_offered_their_teammates_in_the_agent_filter(): void
    {
        $viewer = $this->user('agent', $this->platform);
        $teammate = $this->user('agent', $this->platform);
        $outsider = $this->user('agent', $this->billing);

        $this->actingAs($viewer)
            ->get(route('reports.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('options.agents', fn ($agents) => collect($agents)->pluck('id')->sort()->values()->all()
                    === collect([$viewer->id, $teammate->id])->sort()->values()->all()));

        $this->actingAs($this->user('admin'))
            ->get(route('reports.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('options.agents', fn ($agents) => collect($agents)->pluck('id')->contains($outsider->id)));
    }

    public function test_agents_cannot_widen_their_scope_with_a_team_filter(): void
    {
        $this->actingAs($this->user('agent', $this->platform))
            ->get(route('reports.index', ['team_id' => $this->billing->id]))
            ->assertInertia(fn (Assert $page) => $page->where('summary.resolved', 0));
    }

    public function test_customers_cannot_open_reports(): void
    {
        $customer = $this->user('customer');

        $this->actingAs($customer)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('reports.export', 'customers'))->assertForbidden();
    }

    public function test_the_period_can_be_chosen(): void
    {
        $this->actingAs($this->user('admin'))
            ->get(route('reports.index', ['from' => '2026-11-11', 'to' => '2026-11-30']))
            ->assertInertia(fn (Assert $page) => $page->where('summary.resolved', 1)->where('summary.missed', 1));
    }

    public function test_end_date_cannot_be_before_start_date(): void
    {
        $this->actingAs($this->user('admin'))
            ->get(route('reports.index', ['from' => '2026-11-20', 'to' => '2026-11-01']))
            ->assertSessionHasErrors('to');
    }

    public function test_customer_table_exports_as_csv(): void
    {
        $acme = Customer::create(['type' => 'company', 'name' => 'Acme', 'is_active' => true]);
        $this->finished('2026-11-12 10:00', true, 90, ['customer_id' => $acme->id, 'csat_rating' => 4]);

        $response = $this->actingAs($this->user('admin'))->get(route('reports.export', 'customers'));

        $response->assertOk();
        $this->assertStringContainsString('report-customers-2026-11-01-to-2026-11-20.csv', $response->headers->get('Content-Disposition'));
        $csv = $response->streamedContent();
        $this->assertStringContainsString('Name,Created,Resolved,"Open now"', $csv);
        $this->assertStringContainsString('Acme,1,1,0,1,0,100,1.5,4,1', $csv);
    }

    public function test_breached_tickets_export_as_csv(): void
    {
        $this->reportTicket(['subject' => 'Late one', 'sla_due_at' => '2026-11-15 10:00:00']);

        $csv = $this->actingAs($this->user('admin'))->get(route('reports.export', 'breached'))->streamedContent();

        $this->assertStringContainsString('Reference,Subject', $csv);
        $this->assertStringContainsString('Late one', $csv);
    }

    public function test_unknown_export_sections_are_not_found(): void
    {
        $this->actingAs($this->user('admin'))->get(route('reports.export', 'secrets'))->assertNotFound();
    }
}
