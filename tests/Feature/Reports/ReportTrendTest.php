<?php

namespace Tests\Feature\Reports;

use App\Reports\ReportFilters;
use App\Reports\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTrendTest extends TestCase
{
    use RefreshDatabase, ReportTestHelpers;

    private function trend(string $from, string $to): array
    {
        return (new ReportService(new ReportFilters(
            from: CarbonImmutable::parse($from, 'Africa/Johannesburg')->startOfDay()->utc(),
            to: CarbonImmutable::parse($to, 'Africa/Johannesburg')->endOfDay()->utc(),
        )))->trend();
    }

    public function test_a_month_is_split_into_weeks_starting_on_monday(): void
    {
        $trend = $this->trend('2026-11-01', '2026-11-30');

        $this->assertSame(['2026-10-26', '2026-11-02', '2026-11-09', '2026-11-16', '2026-11-23', '2026-11-30'], array_column($trend, 'start'));
        $this->assertSame('1 Nov', $trend[0]['label']);
        $this->assertSame('2 Nov', $trend[1]['label']);
    }

    public function test_each_week_counts_its_own_tickets(): void
    {
        $this->reportTicket(['created_at' => '2026-11-03 08:00:00']);
        $this->finished('2026-11-04 08:00', true, 60);
        $this->finished('2026-11-11 08:00', false, 60);
        $this->finished('2026-11-12 08:00', true, 60);

        $trend = collect($this->trend('2026-11-01', '2026-11-30'))->keyBy('start');

        $this->assertSame(1, $trend['2026-11-02']['met']);
        $this->assertSame(100.0, $trend['2026-11-02']['compliance']);
        $this->assertSame(50.0, $trend['2026-11-09']['compliance']);
        $this->assertNull($trend['2026-11-16']['compliance']);
        // The two "finished" helper tickets in week 1 and week 2 were created the day before.
        $this->assertSame(2, $trend['2026-11-02']['created']);
    }

    public function test_the_first_bucket_does_not_count_days_before_the_period(): void
    {
        $this->finished('2026-10-28 08:00', true, 60);

        $this->assertSame(0, $this->trend('2026-11-01', '2026-11-30')[0]['resolved']);
    }

    public function test_long_periods_are_grouped_by_month(): void
    {
        $trend = $this->trend('2026-01-01', '2026-06-30');

        $this->assertCount(6, $trend);
        $this->assertSame('Jan 2026', $trend[0]['label']);
    }
}
