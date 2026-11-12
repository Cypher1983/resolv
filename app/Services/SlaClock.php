<?php

namespace App\Services;

use App\Models\Ticket;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Resolution SLA clock for a ticket, measured in business time.
 *
 * due = created_at + (SLA hours + time spent paused), all in business minutes.
 * Methods only set attributes; callers decide when to save.
 */
class SlaClock
{
    private ?BusinessCalendar $calendar;

    public function __construct(?BusinessCalendar $calendar = null)
    {
        $this->calendar = $calendar;
    }

    public function calendar(): BusinessCalendar
    {
        return $this->calendar ??= new BusinessCalendar;
    }

    public function dueAt(Ticket $ticket): ?CarbonImmutable
    {
        $hours = $ticket->effectiveSlaHours();

        if (! $hours || ! $ticket->created_at) {
            return null;
        }

        return $this->calendar()->addBusinessMinutes($ticket->created_at, $hours * 60 + (int) $ticket->sla_paused_minutes);
    }

    /**
     * Moment the given share of the SLA has elapsed (e.g. 0.8 for the warning).
     */
    public function thresholdAt(Ticket $ticket, float $share): ?CarbonImmutable
    {
        $hours = $ticket->effectiveSlaHours();

        if (! $hours || ! $ticket->created_at) {
            return null;
        }

        $minutes = (int) round($hours * 60 * $share) + (int) $ticket->sla_paused_minutes;

        return $this->calendar()->addBusinessMinutes($ticket->created_at, $minutes);
    }

    public function start(Ticket $ticket): void
    {
        $ticket->sla_due_at = $this->dueAt($ticket);

        if ($ticket->status === 'pending') {
            $ticket->sla_paused_at = $ticket->created_at;
        }
    }

    public function pause(Ticket $ticket, ?CarbonInterface $at = null): void
    {
        $ticket->sla_paused_at ??= $at ?? now();
    }

    public function resume(Ticket $ticket, ?CarbonInterface $at = null): void
    {
        if (! $ticket->sla_paused_at) {
            return;
        }

        $ticket->sla_paused_minutes = (int) $ticket->sla_paused_minutes
            + $this->calendar()->businessMinutesBetween($ticket->sla_paused_at, $at ?? now());
        $ticket->sla_paused_at = null;

        $this->recalculate($ticket);
    }

    public function recalculate(Ticket $ticket): void
    {
        $ticket->sla_due_at = $this->dueAt($ticket);
    }

    /**
     * Business minutes left until the due date (negative once overdue). While paused,
     * the figure is frozen at the moment the clock stopped.
     */
    public function remainingMinutes(Ticket $ticket, ?CarbonInterface $now = null): ?int
    {
        if (! $ticket->sla_due_at) {
            return null;
        }

        $reference = $ticket->sla_paused_at ?? $now ?? now();

        return $reference->lessThanOrEqualTo($ticket->sla_due_at)
            ? $this->calendar()->businessMinutesBetween($reference, $ticket->sla_due_at)
            : -$this->calendar()->businessMinutesBetween($ticket->sla_due_at, $reference);
    }
}
