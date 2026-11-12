<?php

namespace Tests\Feature\Reports;

use App\Models\Customer;
use App\Models\Team;
use App\Models\User;
use App\Reports\ReportFilters;
use App\Reports\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportBreakdownTest extends TestCase
{
    use RefreshDatabase, ReportTestHelpers;

    private function report(): ReportService
    {
        return new ReportService(new ReportFilters(
            from: CarbonImmutable::parse('2026-11-01 00:00', 'UTC'),
            to: CarbonImmutable::parse('2026-11-30 23:59:59', 'UTC'),
        ));
    }

    public function test_customers_are_listed_with_their_sla_figures(): void
    {
        $acme = Customer::create(['type' => 'company', 'name' => 'Acme', 'is_active' => true]);
        $globex = Customer::create(['type' => 'company', 'name' => 'Globex', 'is_active' => true]);
        $this->finished('2026-11-10 10:00', true, 60, ['customer_id' => $acme->id, 'csat_rating' => 5]);
        $this->finished('2026-11-11 10:00', false, 300, ['customer_id' => $acme->id, 'csat_rating' => 2]);
        $this->finished('2026-11-12 10:00', true, 30, ['customer_id' => $globex->id]);
        $this->reportTicket(['customer_id' => $globex->id, 'created_at' => '2026-11-20 10:00:00']);

        $rows = collect($this->report()->byCustomer())->keyBy('name');

        $this->assertSame(['Acme', 'Globex'], $rows->keys()->all());
        $this->assertSame(2, $rows['Acme']['resolved']);
        $this->assertSame(50.0, $rows['Acme']['compliance']);
        $this->assertSame(180, $rows['Acme']['avg_resolution_minutes']);
        $this->assertSame(3.5, $rows['Acme']['csat_average']);
        $this->assertSame(1, $rows['Globex']['open']);
        $this->assertSame(100.0, $rows['Globex']['compliance']);
    }

    public function test_tickets_without_an_agent_are_grouped_as_unassigned(): void
    {
        $agent = User::factory()->create(['name' => 'Sam Agent']);
        $this->finished('2026-11-10 10:00', true, 60, ['assigned_to' => $agent->id]);
        $this->finished('2026-11-10 10:00', false, 60);

        $rows = collect($this->report()->byAgent())->keyBy('name');

        $this->assertSame(1, $rows['Sam Agent']['met']);
        $this->assertSame(1, $rows['Unassigned']['missed']);
        $this->assertNull($rows['Unassigned']['key']);
    }

    public function test_deleted_teams_keep_their_name(): void
    {
        $team = Team::create(['name' => 'Legacy Team', 'color' => '#2563EB']);
        $this->finished('2026-11-10 10:00', true, 60, ['team_id' => $team->id]);
        $team->delete();

        $this->assertSame('Legacy Team', $this->report()->byTeam()[0]['name']);
    }

    public function test_priorities_follow_their_configured_order(): void
    {
        $this->finished('2026-11-10 10:00', true, 60, ['priority' => 'low']);
        $this->finished('2026-11-10 10:00', true, 60, ['priority' => 'urgent']);
        $this->finished('2026-11-10 10:00', false, 60, ['priority' => 'urgent']);

        $rows = $this->report()->byPriority();

        $this->assertSame(['Low', 'Urgent'], array_column($rows, 'name'));
        $this->assertSame(50.0, $rows[1]['compliance']);
        $this->assertNotEmpty($rows[0]['color']);
    }

    public function test_busiest_groups_come_first(): void
    {
        $quiet = Customer::create(['type' => 'company', 'name' => 'Aardvark', 'is_active' => true]);
        $busy = Customer::create(['type' => 'company', 'name' => 'Zebra', 'is_active' => true]);
        $this->finished('2026-11-10 10:00', true, 60, ['customer_id' => $quiet->id]);
        $this->finished('2026-11-10 10:00', true, 60, ['customer_id' => $busy->id]);
        $this->finished('2026-11-11 10:00', true, 60, ['customer_id' => $busy->id]);

        $this->assertSame('Zebra', $this->report()->byCustomer()[0]['name']);
    }
}
