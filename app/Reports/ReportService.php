<?php

namespace App\Reports;

use App\Models\Ticket;
use Illuminate\Database\Eloquent\Builder;

/**
 * Ticket and SLA figures for a report period. SLA results count in the period a
 * ticket was finished (resolved, or closed without being resolved).
 */
class ReportService
{
    public const FINISHED = ['resolved', 'closed'];

    private const FINISHED_AT = 'COALESCE(tickets.resolved_at, tickets.closed_at)';

    public function __construct(private readonly ReportFilters $filters) {}

    public function filters(): ReportFilters
    {
        return $this->filters;
    }

    /**
     * Headline figures for the period.
     *
     * @return array<string, int|float|null>
     */
    public function summary(): array
    {
        $finished = $this->finishedQuery()
            ->selectRaw('COUNT(*) as resolved')
            ->selectRaw('SUM(CASE WHEN sla_met = 1 THEN 1 ELSE 0 END) as met')
            ->selectRaw('SUM(CASE WHEN sla_met = 0 THEN 1 ELSE 0 END) as missed')
            ->selectRaw('AVG(resolution_business_minutes) as avg_resolution_minutes')
            ->selectRaw('AVG(csat_rating) as csat_average')
            ->selectRaw('COUNT(csat_rating) as csat_responses')
            ->toBase()
            ->first();

        return [
            'created' => $this->createdQuery()->count(),
            'resolved' => (int) $finished->resolved,
            'open' => $this->openQuery()->count(),
            'breached_open' => $this->openQuery()->whereNotNull('sla_breached_at')->count(),
            'met' => (int) $finished->met,
            'missed' => (int) $finished->missed,
            'compliance' => self::compliance((int) $finished->met, (int) $finished->missed),
            'avg_resolution_minutes' => self::roundOrNull($finished->avg_resolution_minutes, 0),
            'csat_average' => self::roundOrNull($finished->csat_average, 2),
            'csat_responses' => (int) $finished->csat_responses,
        ];
    }

    /**
     * Tickets in scope, before any period is applied.
     */
    public function baseQuery(): Builder
    {
        $filters = $this->filters;

        return Ticket::query()
            ->when($filters->customerId, fn (Builder $q, int $id) => $q->where('tickets.customer_id', $id))
            ->when($filters->teamId, fn (Builder $q, int $id) => $q->where('tickets.team_id', $id))
            ->when($filters->agentId, fn (Builder $q, int $id) => $q->where('tickets.assigned_to', $id))
            ->when($filters->priority, fn (Builder $q, string $slug) => $q->where('tickets.priority', $slug))
            ->when($filters->teamScope !== null, fn (Builder $q) => $q->whereIn('tickets.team_id', $filters->teamScope));
    }

    public function createdQuery(): Builder
    {
        return $this->baseQuery()->whereBetween('tickets.created_at', [$this->filters->from, $this->filters->to]);
    }

    public function finishedQuery(): Builder
    {
        return $this->baseQuery()
            ->whereIn('tickets.status', self::FINISHED)
            ->whereRaw(self::FINISHED_AT.' BETWEEN ? AND ?', [$this->filters->from, $this->filters->to]);
    }

    /**
     * Tickets still open right now (not limited to the period).
     */
    public function openQuery(): Builder
    {
        return $this->baseQuery()->whereNotIn('tickets.status', self::FINISHED);
    }

    public static function compliance(int $met, int $missed): ?float
    {
        $total = $met + $missed;

        return $total ? round($met / $total * 100, 1) : null;
    }

    private static function roundOrNull(mixed $value, int $precision): int|float|null
    {
        if ($value === null) {
            return null;
        }

        return $precision === 0 ? (int) round((float) $value) : round((float) $value, $precision);
    }
}
