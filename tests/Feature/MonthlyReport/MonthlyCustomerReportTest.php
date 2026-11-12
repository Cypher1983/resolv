<?php

namespace Tests\Feature\MonthlyReport;

use App\Models\Customer;
use App\Reports\MonthlyCustomerReport;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Reports\ReportTestHelpers;
use Tests\TestCase;

class MonthlyCustomerReportTest extends TestCase
{
    use RefreshDatabase, ReportTestHelpers;

    private Customer $acme;

    protected function setUp(): void
    {
        parent::setUp();

        $this->acme = Customer::create(['type' => 'company', 'name' => 'Acme', 'is_active' => true]);
    }

    public function test_previous_month_is_reported_in_the_business_timezone(): void
    {
        // 23:30 UTC on 30 November is already 1 December in Johannesburg.
        $report = MonthlyCustomerReport::forPreviousMonth($this->acme, CarbonImmutable::parse('2026-11-30 23:30', 'UTC'));

        $this->assertSame('November 2026', $report->periodLabel());
        $this->assertSame('2026-11-01', $report->period()->toDateString());
    }

    public function test_report_covers_only_this_customer_and_month(): void
    {
        $other = Customer::create(['type' => 'company', 'name' => 'Globex', 'is_active' => true]);
        $this->finished('2026-10-10 10:00', true, 90, ['customer_id' => $this->acme->id, 'subject' => 'Printer fixed', 'csat_rating' => 5]);
        $this->finished('2026-10-12 10:00', false, 900, ['customer_id' => $this->acme->id, 'subject' => 'VPN slow']);
        $this->finished('2026-10-12 10:00', true, 60, ['customer_id' => $other->id]);
        $this->finished('2026-09-12 10:00', true, 60, ['customer_id' => $this->acme->id]);

        $data = (new MonthlyCustomerReport($this->acme, CarbonImmutable::parse('2026-10-15')))->data();

        $this->assertSame('Acme', $data['customer']);
        $this->assertSame('October 2026', $data['period']);
        $this->assertSame(2, $data['summary']['resolved']);
        $this->assertSame(50.0, $data['summary']['compliance']);
        $this->assertSame(5.0, $data['summary']['csat_average']);
        $this->assertSame(['Printer fixed', 'VPN slow'], array_column($data['resolved_tickets'], 'subject'));
        $this->assertSame(1.5, $data['resolved_tickets'][0]['business_hours']);
        $this->assertTrue($data['resolved_tickets'][0]['sla_met']);
        $this->assertSame('Medium', $data['resolved_tickets'][0]['priority']);
    }

    public function test_open_tickets_are_those_unfinished_at_month_end(): void
    {
        $this->reportTicket(['customer_id' => $this->acme->id, 'subject' => 'Still open', 'created_at' => '2026-10-05 10:00:00']);
        $this->finished('2026-11-03 10:00', true, 60, ['customer_id' => $this->acme->id, 'subject' => 'Closed in November', 'created_at' => '2026-10-20 10:00:00']);
        $this->finished('2026-10-25 10:00', true, 60, ['customer_id' => $this->acme->id, 'subject' => 'Closed in October']);
        $this->reportTicket(['customer_id' => $this->acme->id, 'subject' => 'Logged in November', 'created_at' => '2026-11-02 10:00:00']);

        $data = (new MonthlyCustomerReport($this->acme, CarbonImmutable::parse('2026-10-15')))->data();

        $this->assertSame(['Still open', 'Closed in November'], array_column($data['open_tickets'], 'subject'));
    }

    public function test_a_quiet_month_still_produces_a_report(): void
    {
        $data = (new MonthlyCustomerReport($this->acme, CarbonImmutable::parse('2026-10-15')))->data();

        $this->assertSame(0, $data['summary']['created']);
        $this->assertSame([], $data['resolved_tickets']);
        $this->assertNull($data['summary']['compliance']);
    }
}
