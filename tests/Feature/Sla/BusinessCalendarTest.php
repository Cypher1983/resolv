<?php

namespace Tests\Feature\Sla;

use App\Models\BusinessHour;
use App\Models\Holiday;
use App\Models\Setting;
use App\Services\BusinessCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Uses the seeded defaults: Mon-Fri 08:00-16:30 Africa/Johannesburg (UTC+2) and SA public holidays.
 * 2026-11-16 is a Monday.
 */
class BusinessCalendarTest extends TestCase
{
    use RefreshDatabase;

    private function sast(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse($time, 'Africa/Johannesburg');
    }

    private function calendar(): BusinessCalendar
    {
        return new BusinessCalendar;
    }

    private function assertMoment(string $expectedSast, CarbonImmutable $actual): void
    {
        $this->assertSame($this->sast($expectedSast)->getTimestamp(), $actual->getTimestamp(), "Expected {$expectedSast} SAST, got {$actual->setTimezone('Africa/Johannesburg')}");
    }

    public function test_adding_time_within_the_same_working_day(): void
    {
        $this->assertMoment('2026-11-16 10:00', $this->calendar()->addBusinessMinutes($this->sast('2026-11-16 09:00'), 60));
    }

    public function test_time_rolls_over_to_the_next_morning(): void
    {
        $this->assertMoment('2026-11-17 08:30', $this->calendar()->addBusinessMinutes($this->sast('2026-11-16 16:00'), 60));
    }

    public function test_weekends_are_skipped(): void
    {
        $this->assertMoment('2026-11-23 08:30', $this->calendar()->addBusinessMinutes($this->sast('2026-11-20 16:00'), 60));
    }

    public function test_tickets_logged_before_opening_start_at_opening_time(): void
    {
        $this->assertMoment('2026-11-16 08:30', $this->calendar()->addBusinessMinutes($this->sast('2026-11-16 06:00'), 30));
    }

    public function test_annual_holidays_are_skipped(): void
    {
        // Wednesday 16 December is the Day of Reconciliation.
        $this->assertMoment('2026-12-17 08:30', $this->calendar()->addBusinessMinutes($this->sast('2026-12-15 16:00'), 60));
    }

    public function test_one_off_holidays_are_skipped(): void
    {
        // Good Friday 26 March 2027 and Family Day 29 March 2027.
        $this->assertMoment('2027-03-30 08:30', $this->calendar()->addBusinessMinutes($this->sast('2027-03-25 16:00'), 60));
    }

    public function test_days_open_24_hours(): void
    {
        BusinessHour::where('weekday', 6)->update(['is_open' => true, 'opens_at' => '00:00', 'closes_at' => '24:00']);

        $this->assertMoment('2026-11-21 00:30', $this->calendar()->addBusinessMinutes($this->sast('2026-11-20 16:00'), 60));
    }

    public function test_without_any_business_hours_the_clock_runs_24_7(): void
    {
        BusinessHour::query()->update(['is_open' => false]);

        $this->assertMoment('2026-11-21 16:00', $this->calendar()->addBusinessMinutes($this->sast('2026-11-20 16:00'), 24 * 60));
    }

    public function test_results_are_returned_in_the_app_timezone(): void
    {
        $due = $this->calendar()->addBusinessMinutes($this->sast('2026-11-16 09:00'), 60);

        $this->assertSame(config('app.timezone'), $due->getTimezone()->getName());
    }

    public function test_business_timezone_is_configurable(): void
    {
        Setting::put('sla.timezone', 'UTC');

        $due = $this->calendar()->addBusinessMinutes(CarbonImmutable::parse('2026-11-16 16:00', 'UTC'), 60);

        $this->assertSame('2026-11-17 08:30', $due->setTimezone('UTC')->format('Y-m-d H:i'));
    }

    public function test_minutes_between_span_nights_and_weekends(): void
    {
        $calendar = $this->calendar();

        $this->assertSame(90, $calendar->businessMinutesBetween($this->sast('2026-11-16 16:00'), $this->sast('2026-11-17 09:00')));
        $this->assertSame(90, $calendar->businessMinutesBetween($this->sast('2026-11-20 16:00'), $this->sast('2026-11-23 09:00')));
        $this->assertSame(0, $calendar->businessMinutesBetween($this->sast('2026-11-21 09:00'), $this->sast('2026-11-22 17:00')));
    }

    public function test_minutes_between_is_zero_when_the_end_is_not_later(): void
    {
        $this->assertSame(0, $this->calendar()->businessMinutesBetween($this->sast('2026-11-17 09:00'), $this->sast('2026-11-16 09:00')));
    }

    public function test_adding_and_measuring_are_consistent(): void
    {
        $calendar = $this->calendar();
        $from = $this->sast('2026-11-19 14:17');

        foreach ([1, 45, 510, 2000, 10000] as $minutes) {
            $this->assertSame($minutes, $calendar->businessMinutesBetween($from, $calendar->addBusinessMinutes($from, $minutes)));
        }
    }

    public function test_is_business_time(): void
    {
        $calendar = $this->calendar();

        $this->assertTrue($calendar->isBusinessTime($this->sast('2026-11-16 10:00')));
        $this->assertFalse($calendar->isBusinessTime($this->sast('2026-11-16 16:30')));
        $this->assertFalse($calendar->isBusinessTime($this->sast('2026-11-21 10:00')));
        $this->assertFalse($calendar->isBusinessTime($this->sast('2026-12-16 10:00')));
    }

    public function test_new_holidays_are_respected(): void
    {
        Holiday::create(['date' => '2026-11-17', 'name' => 'Company day', 'repeats_annually' => false]);

        $this->assertMoment('2026-11-18 08:30', $this->calendar()->addBusinessMinutes($this->sast('2026-11-16 16:00'), 60));
    }

    public function test_daylight_saving_days_are_measured_in_real_minutes(): void
    {
        // Europe/London springs forward on Sunday 28 March 2027, so that day only has 23 hours.
        Setting::put('sla.timezone', 'Europe/London');
        BusinessHour::where('weekday', 0)->update(['is_open' => true, 'opens_at' => '00:00', 'closes_at' => '24:00']);

        $minutes = $this->calendar()->businessMinutesBetween(
            CarbonImmutable::parse('2027-03-28 00:00', 'Europe/London'),
            CarbonImmutable::parse('2027-03-29 00:00', 'Europe/London'),
        );

        $this->assertSame(23 * 60, $minutes);
    }
}
