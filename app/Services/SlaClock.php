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
     * Snapshot the outcome when a ticket is finished: whether the SLA was met and how
     * much business time it took, excluding time paused while awaiting the customer.
     */
    public function recordOutcome(Ticket $ticket, ?CarbonInterface $finishedAt = null): void
    {
        $finishedAt ??= $ticket->resolved_at ?? $ticket->closed_at ?? now();

        $ticket->sla_met = $ticket->sla_due_at ? $finishedAt->lessThanOrEqualTo($ticket->sla_due_at) : null;
        $ticket->resolution_business_minutes = $ticket->created_at
            ? max(0, $this->calendar()->businessMinutesBetween($ticket->created_at, $finishedAt) - (int) $ticket->sla_paused_minutes)
            : null;
    }

    public function clearOutcome(Ticket $ticket): void
    {
        $ticket->sla_met = null;
        $ticket->resolution_business_minutes = null;
    }

    /**
     * Display summary of a ticket's SLA:
     * none | running | at_risk (last 20%) | paused | breached | met | missed.
     *
     * @return array{state: string, due_at: ?string, remaining_minutes: ?int, sla_minutes: ?int}
     */
    public function status(Ticket $ticket, ?CarbonInterface $now = null): array
    {
        $slaMinutes = $ticket->effectiveSlaHours() ? $ticket->effectiveSlaHours() * 60 : null;
        $summary = fn (string $state, ?int $remaining = null) => [
            'state' => $state,
            'due_at' => $ticket->sla_due_at?->toIso8601String(),
            'remaining_minutes' => $remaining,
            'sla_minutes' => $slaMinutes,
        ];

        if (! $ticket->sla_due_at) {
            return $summary('none');
        }

        if (in_array($ticket->status, ['resolved', 'closed'], true)) {
            $finishedAt = $ticket->resolved_at ?? $ticket->closed_at ?? $ticket->updated_at;

            return $summary($finishedAt && $finishedAt->lessThanOrEqualTo($ticket->sla_due_at) ? 'met' : 'missed');
        }

        $remaining = $this->remainingMinutes($ticket, $now);

        return match (true) {
            $ticket->sla_paused_at !== null => $summary('paused', $remaining),
            $remaining < 0 || $ticket->sla_breached_at !== null => $summary('breached', $remaining),
            $slaMinutes && $remaining <= $slaMinutes * 0.2 => $summary('at_risk', $remaining),
            default => $summary('running', $remaining),
        };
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
