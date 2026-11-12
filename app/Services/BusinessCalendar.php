<?php

namespace App\Services;

use App\Models\BusinessHour;
use App\Models\Holiday;
use App\Models\Setting;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * System-wide working calendar for the SLA clock: weekly business hours,
 * public holidays and the business timezone, all editable by admins.
 */
class BusinessCalendar
{
    /** @var array<int, BusinessHour> keyed by weekday (0 = Sunday) */
    private array $hours;

    /** @var Collection<int, Holiday> */
    private Collection $holidays;

    private string $timezone;

    public function __construct()
    {
        $this->hours = BusinessHour::all()->keyBy('weekday')->all();
        $this->holidays = Holiday::all();
        $this->timezone = Setting::get('sla.timezone', config('app.timezone'));
    }

    public function timezone(): string
    {
        return $this->timezone;
    }

    /**
     * Whether any weekday has working hours. Without any, the clock falls back to 24/7.
     */
    public function hasBusinessHours(): bool
    {
        return collect($this->hours)->contains(
            fn (BusinessHour $day) => $day->opensAtMinutes() !== null
                && $day->closesAtMinutes() > $day->opensAtMinutes()
        );
    }

    public function isHoliday(CarbonInterface $day): bool
    {
        $local = $this->local($day);

        return $this->holidays->contains(fn (Holiday $holiday) => $holiday->fallsOn($local));
    }

    public function isBusinessTime(CarbonInterface $moment): bool
    {
        if (! $this->hasBusinessHours()) {
            return true;
        }

        foreach ($this->windowsOn($moment) as [$start, $end]) {
            if ($moment->greaterThanOrEqualTo($start) && $moment->lessThan($end)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Working periods [start, end) on the local calendar day containing $day.
     *
     * @return array<int, array{0: CarbonImmutable, 1: CarbonImmutable}>
     */
    public function windowsOn(CarbonInterface $day): array
    {
        $date = $this->local($day)->startOfDay();

        if ($this->isHoliday($date)) {
            return [];
        }

        $hours = $this->hours[$date->dayOfWeek] ?? null;
        $opens = $hours?->opensAtMinutes();
        $closes = $hours?->closesAtMinutes();

        if ($opens === null || $closes === null || $closes <= $opens) {
            return [];
        }

        return [[$this->at($date, $opens), $this->at($date, $closes)]];
    }

    /**
     * The moment that is $minutes of business time after $from, in the app timezone.
     */
    public function addBusinessMinutes(CarbonInterface $from, int $minutes): CarbonImmutable
    {
        $remaining = max(0, $minutes) * 60;
        $cursor = $this->local($from);

        if ($remaining === 0) {
            return $this->toAppTimezone($cursor);
        }

        if (! $this->hasBusinessHours()) {
            return $this->toAppTimezone($cursor->addSeconds($remaining));
        }

        // Ten years of days is far beyond any SLA; it only guards against a calendar with no usable time.
        for ($day = 0; $day < 3660; $day++) {
            foreach ($this->windowsOn($cursor) as [$start, $end]) {
                $start = $start->greaterThan($cursor) ? $start : $cursor;

                if ($start->greaterThanOrEqualTo($end)) {
                    continue;
                }

                $available = $end->getTimestamp() - $start->getTimestamp();

                if ($remaining <= $available) {
                    return $this->toAppTimezone($start->addSeconds($remaining));
                }

                $remaining -= $available;
            }

            $cursor = $cursor->addDay()->startOfDay();
        }

        throw new \RuntimeException('No business time available within ten years; check business hours and holidays.');
    }

    /**
     * Whole minutes of business time between two moments (0 when $to is not after $from).
     */
    public function businessMinutesBetween(CarbonInterface $from, CarbonInterface $to): int
    {
        $start = $this->local($from);
        $end = $this->local($to);

        if ($end->lessThanOrEqualTo($start)) {
            return 0;
        }

        if (! $this->hasBusinessHours()) {
            return intdiv($end->getTimestamp() - $start->getTimestamp(), 60);
        }

        $seconds = 0;

        for ($cursor = $start; $cursor->lessThan($end); $cursor = $cursor->addDay()->startOfDay()) {
            foreach ($this->windowsOn($cursor) as [$windowStart, $windowEnd]) {
                $overlapStart = $windowStart->greaterThan($start) ? $windowStart : $start;
                $overlapEnd = $windowEnd->lessThan($end) ? $windowEnd : $end;

                if ($overlapEnd->greaterThan($overlapStart)) {
                    $seconds += $overlapEnd->getTimestamp() - $overlapStart->getTimestamp();
                }
            }
        }

        return intdiv($seconds, 60);
    }

    private function local(CarbonInterface $moment): CarbonImmutable
    {
        return CarbonImmutable::instance($moment)->setTimezone($this->timezone);
    }

    /**
     * Wall-clock time on a local date, built with setTime so DST shifts are respected.
     */
    private function at(CarbonImmutable $date, int $minutes): CarbonImmutable
    {
        return $minutes >= 1440
            ? $date->addDay()->startOfDay()
            : $date->setTime(intdiv($minutes, 60), $minutes % 60);
    }

    private function toAppTimezone(CarbonImmutable $moment): CarbonImmutable
    {
        return $moment->setTimezone(config('app.timezone'));
    }
}
