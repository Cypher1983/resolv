<?php

namespace Tests\Feature\MonthlyReport;

use App\Jobs\SendMonthlyCustomerReport;
use App\Models\Customer;
use App\Models\MonthlyReport;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SendMonthlyCustomerReportsCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();

        // Customers are reported on from the month they are created, so create them well before
        // the run dates below; otherwise the result depends on the real date the suite runs on.
        $this->travelTo(CarbonImmutable::parse('2026-10-15 10:00', 'Africa/Johannesburg'));
    }

    private function customer(string $name, array $attributes = []): Customer
    {
        return Customer::create(array_merge(['type' => 'company', 'name' => $name, 'is_active' => true], $attributes));
    }

    private function reportedFrom(Customer $customer, string $month): Customer
    {
        $customer->forceFill(['monthly_report_from' => $month])->save();

        return $customer;
    }

    private function runOn(string $sastDate): void
    {
        $this->travelTo(CarbonImmutable::parse("{$sastDate} 07:00", 'Africa/Johannesburg'));
        $this->artisan('reports:send-monthly')->assertSuccessful();
    }

    private function queuedFor(Customer $customer): bool
    {
        return Queue::pushed(SendMonthlyCustomerReport::class, fn ($job) => $job->customerId === $customer->id)->isNotEmpty();
    }

    public function test_customers_are_sent_last_months_report_on_their_day(): void
    {
        $first = $this->customer('Day one');
        $fifteenth = $this->customer('Day fifteen', ['monthly_report_day' => 15]);

        $this->runOn('2026-12-01');

        $this->assertTrue($this->queuedFor($first));
        $this->assertFalse($this->queuedFor($fifteenth));
        Queue::assertPushed(SendMonthlyCustomerReport::class, fn ($job) => $job->period === '2026-11-01');
    }

    public function test_a_missed_day_is_caught_up_later_in_the_month(): void
    {
        $customer = $this->customer('Day five', ['monthly_report_day' => 5]);

        $this->runOn('2026-12-09');

        $this->assertTrue($this->queuedFor($customer));
    }

    public function test_reports_already_attempted_for_the_month_are_not_queued_again(): void
    {
        $sent = $this->customer('Sent');
        $failed = $this->customer('Failed');
        $previousMonthOnly = $this->customer('Old log');
        MonthlyReport::create(['customer_id' => $sent->id, 'period' => '2026-11-01', 'sent_at' => now()]);
        MonthlyReport::create(['customer_id' => $failed->id, 'period' => '2026-11-01', 'failed_at' => now(), 'error' => 'No email']);
        MonthlyReport::create(['customer_id' => $previousMonthOnly->id, 'period' => '2026-10-01', 'sent_at' => now()]);

        $this->runOn('2026-12-02');

        $this->assertFalse($this->queuedFor($sent));
        $this->assertFalse($this->queuedFor($failed));
        $this->assertTrue($this->queuedFor($previousMonthOnly));
    }

    public function test_opted_out_and_inactive_customers_are_skipped(): void
    {
        $optedOut = $this->customer('Opted out', ['monthly_report_enabled' => false]);
        $inactive = $this->customer('Inactive', ['is_active' => false]);

        $this->runOn('2026-12-01');

        $this->assertFalse($this->queuedFor($optedOut));
        $this->assertFalse($this->queuedFor($inactive));
    }

    public function test_months_before_a_customers_first_report_month_are_skipped(): void
    {
        $startsNextMonth = $this->reportedFrom($this->customer('Starts December'), '2026-12-01');
        $startedLastMonth = $this->reportedFrom($this->customer('Started November'), '2026-11-01');

        $this->runOn('2026-12-01');

        $this->assertFalse($this->queuedFor($startsNextMonth));
        $this->assertTrue($this->queuedFor($startedLastMonth));
    }

    public function test_new_customers_are_first_reported_on_for_the_month_they_were_added(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-20 10:00', 'Africa/Johannesburg'));
        $customer = $this->customer('Added in November');

        $this->assertSame('2026-11-01', $customer->monthly_report_from->toDateString());

        $this->runOn('2026-12-01');

        $this->assertTrue($this->queuedFor($customer));
    }

    public function test_january_reports_on_december_of_the_previous_year(): void
    {
        $this->customer('New year');

        $this->runOn('2027-01-01');

        Queue::assertPushed(SendMonthlyCustomerReport::class, fn ($job) => $job->period === '2026-12-01');
    }
}
