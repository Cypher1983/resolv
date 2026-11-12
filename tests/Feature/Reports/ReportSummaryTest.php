<?php

namespace Tests\Feature\Reports;

use App\Models\Customer;
use App\Models\Team;
use App\Reports\ReportFilters;
use App\Reports\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportSummaryTest extends TestCase
{
    use RefreshDatabase, ReportTestHelpers;

    private function november(array $overrides = []): ReportService
    {
        return new ReportService(new ReportFilters(
            from: CarbonImmutable::parse('2026-11-01 00:00', 'UTC'),
            to: CarbonImmutable::parse('2026-11-30 23:59:59', 'UTC'),
            customerId: $overrides['customerId'] ?? null,
            teamId: $overrides['teamId'] ?? null,
            agentId: $overrides['agentId'] ?? null,
            priority: $overrides['priority'] ?? null,
            teamScope: $overrides['teamScope'] ?? null,
        ));
    }

    public function test_summary_counts_sla_results_for_tickets_finished_in_the_period(): void
    {
        $this->finished('2026-11-10 10:00', true, 60, ['csat_rating' => 5]);
        $this->finished('2026-11-12 10:00', true, 120, ['csat_rating' => 4]);
        $this->finished('2026-11-15 10:00', false, 600);
        $this->finished('2026-10-30 10:00', false, 900); // previous month
        $this->reportTicket(['created_at' => '2026-11-20 10:00:00']);
        $this->reportTicket(['created_at' => '2026-11-21 10:00:00', 'sla_breached_at' => '2026-11-22 10:00:00']);

        $summary = $this->november()->summary();

        $this->assertSame(2, $summary['met']);
        $this->assertSame(1, $summary['missed']);
        $this->assertSame(3, $summary['resolved']);
        $this->assertSame(66.7, $summary['compliance']);
        $this->assertSame(260, $summary['avg_resolution_minutes']);
        $this->assertSame(4.5, $summary['csat_average']);
        $this->assertSame(2, $summary['csat_responses']);
        $this->assertSame(2, $summary['open']);
        $this->assertSame(1, $summary['breached_open']);
    }

    public function test_created_counts_tickets_logged_in_the_period(): void
    {
        $this->reportTicket(['created_at' => '2026-11-03 10:00:00']);
        $this->reportTicket(['created_at' => '2026-10-28 10:00:00']);

        $this->assertSame(1, $this->november()->summary()['created']);
    }

    public function test_closed_without_resolving_counts_by_close_date(): void
    {
        $this->reportTicket([
            'status' => 'closed',
            'closed_at' => '2026-11-05 10:00:00',
            'sla_met' => true,
            'resolution_business_minutes' => 30,
        ]);

        $this->assertSame(1, $this->november()->summary()['met']);
    }

    public function test_compliance_is_null_without_sla_results(): void
    {
        $this->assertNull($this->november()->summary()['compliance']);
        $this->assertNull($this->november()->summary()['avg_resolution_minutes']);
    }

    public function test_customer_team_and_priority_filters_narrow_the_figures(): void
    {
        $acme = Customer::create(['type' => 'company', 'name' => 'Acme', 'is_active' => true]);
        $team = Team::create(['name' => 'Platform', 'color' => '#2563EB']);
        $this->finished('2026-11-10 10:00', true, 60, ['customer_id' => $acme->id, 'team_id' => $team->id]);
        $this->finished('2026-11-10 10:00', false, 60, ['priority' => 'high']);

        $this->assertSame(1, $this->november(['customerId' => $acme->id])->summary()['resolved']);
        $this->assertSame(1, $this->november(['teamId' => $team->id])->summary()['met']);
        $this->assertSame(1, $this->november(['priority' => 'high'])->summary()['missed']);
    }

    public function test_team_scope_hides_other_teams_tickets(): void
    {
        $mine = Team::create(['name' => 'Mine', 'color' => '#2563EB']);
        $other = Team::create(['name' => 'Other', 'color' => '#16A34A']);
        $this->finished('2026-11-10 10:00', true, 60, ['team_id' => $mine->id]);
        $this->finished('2026-11-10 10:00', true, 60, ['team_id' => $other->id]);
        $this->finished('2026-11-10 10:00', true, 60);

        $this->assertSame(1, $this->november(['teamScope' => [$mine->id]])->summary()['resolved']);
        $this->assertSame(0, $this->november(['teamScope' => []])->summary()['resolved']);
    }

    public function test_customer_month_filter_uses_business_timezone_month_boundaries(): void
    {
        $acme = Customer::create(['type' => 'company', 'name' => 'Acme', 'is_active' => true]);
        // 23:30 UTC on 31 October is 01:30 on 1 November in Johannesburg.
        $this->finished('2026-10-31 23:30', true, 60, ['customer_id' => $acme->id]);

        $filters = ReportFilters::forCustomerMonth($acme->id, CarbonImmutable::parse('2026-11-15'));

        $this->assertSame(1, (new ReportService($filters))->summary()['resolved']);
        $this->assertSame(['from' => '2026-11-01', 'to' => '2026-11-30'], $filters->dates());
    }
}
