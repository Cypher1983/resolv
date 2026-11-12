<?php

namespace App\Reports;

use App\Models\Customer;
use App\Models\Priority;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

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
     * Created vs finished tickets and SLA compliance per week (per month for periods
     * longer than 13 weeks), bucketed in the business timezone.
     *
     * @return array<int, array{label: string, start: string, created: int, resolved: int, met: int, missed: int, compliance: ?float}>
     */
    public function trend(): array
    {
        $timezone = ReportFilters::timezone();
        $from = $this->filters->from->setTimezone($timezone);
        $to = $this->filters->to->setTimezone($timezone);
        $monthly = $from->diffInWeeks($to) > 13;
        $cursor = $monthly ? $from->startOfMonth() : $from->startOfWeek();
        $buckets = [];

        while ($cursor->lessThanOrEqualTo($to)) {
            $next = $monthly ? $cursor->addMonth() : $cursor->addWeek();
            $start = $cursor->greaterThan($from) ? $cursor : $from;
            $end = $next->subSecond()->lessThan($to) ? $next->subSecond() : $to;

            $window = new self(new ReportFilters(
                from: $start->utc(),
                to: $end->utc(),
                customerId: $this->filters->customerId,
                teamId: $this->filters->teamId,
                agentId: $this->filters->agentId,
                priority: $this->filters->priority,
                teamScope: $this->filters->teamScope,
            ));

            $met = (clone $window->finishedQuery())->where('sla_met', true)->count();
            $missed = (clone $window->finishedQuery())->where('sla_met', false)->count();

            $buckets[] = [
                // Label by the first day actually covered, so a clipped first week reads "1 Nov", not "26 Oct".
                'label' => $monthly ? $start->format('M Y') : $start->format('j M'),
                'start' => $cursor->toDateString(),
                'created' => $window->createdQuery()->count(),
                'resolved' => $window->finishedQuery()->count(),
                'met' => $met,
                'missed' => $missed,
                'compliance' => self::compliance($met, $missed),
            ];

            $cursor = $next;
        }

        return $buckets;
    }

    /**
     * Period figures grouped by a ticket column (customer_id, team_id, assigned_to, priority).
     * Tickets without a value are grouped under the key "" (e.g. unassigned).
     *
     * @return Collection<string, array<string, int|float|null>>
     */
    public function groupedBy(string $column): Collection
    {
        $qualified = "tickets.{$column}";

        $finished = $this->finishedQuery()
            ->selectRaw("{$qualified} as group_key")
            ->selectRaw('COUNT(*) as resolved')
            ->selectRaw('SUM(CASE WHEN sla_met = 1 THEN 1 ELSE 0 END) as met')
            ->selectRaw('SUM(CASE WHEN sla_met = 0 THEN 1 ELSE 0 END) as missed')
            ->selectRaw('AVG(resolution_business_minutes) as avg_resolution_minutes')
            ->selectRaw('AVG(csat_rating) as csat_average')
            ->selectRaw('COUNT(csat_rating) as csat_responses')
            ->groupBy($qualified)
            ->toBase()
            ->get()
            ->keyBy(fn ($row) => (string) $row->group_key);

        $created = $this->countBy($this->createdQuery(), $qualified);
        $open = $this->countBy($this->openQuery(), $qualified);

        return $finished->keys()
            ->merge($created->keys())
            ->merge($open->keys())
            ->unique()
            ->mapWithKeys(function (string $key) use ($finished, $created, $open) {
                $row = $finished->get($key);
                $met = (int) ($row->met ?? 0);
                $missed = (int) ($row->missed ?? 0);

                return [$key => [
                    'key' => $key === '' ? null : $key,
                    'created' => (int) $created->get($key, 0),
                    'resolved' => (int) ($row->resolved ?? 0),
                    'open' => (int) $open->get($key, 0),
                    'met' => $met,
                    'missed' => $missed,
                    'compliance' => self::compliance($met, $missed),
                    'avg_resolution_minutes' => self::roundOrNull($row->avg_resolution_minutes ?? null, 0),
                    'csat_average' => self::roundOrNull($row->csat_average ?? null, 2),
                    'csat_responses' => (int) ($row->csat_responses ?? 0),
                ]];
            });
    }

    /**
     * Open tickets past their deadline right now (paused ones excluded), most overdue first.
     *
     * @return array<int, array<string, mixed>>
     */
    public function breachedOpen(int $limit = 25): array
    {
        return $this->openQuery()
            ->whereNull('tickets.sla_paused_at')
            ->where(fn (Builder $q) => $q->whereNotNull('tickets.sla_breached_at')->orWhere('tickets.sla_due_at', '<', now()))
            ->with(['customer:id,name', 'assignedAgent:id,name', 'team:id,name'])
            ->orderBy('tickets.sla_due_at')
            ->limit($limit)
            ->get()
            ->map(fn (Ticket $ticket) => [
                'id' => $ticket->id,
                'reference_id' => $ticket->reference_id,
                'subject' => $ticket->subject,
                'priority' => $ticket->priority,
                'status' => $ticket->status,
                'customer' => $ticket->customer?->name,
                'assignee' => $ticket->assignedAgent?->name,
                'team' => $ticket->team?->name,
                'due_at' => $ticket->sla_due_at?->toIso8601String(),
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function byPriority(): array
    {
        $priorities = Priority::withTrashed()->orderBy('position')->get(['slug', 'name', 'color']);
        $rows = $this->groupedBy('priority');

        // Keep the configured priority order rather than sorting by volume.
        return $priorities
            ->filter(fn (Priority $priority) => $rows->has($priority->slug))
            ->map(fn (Priority $priority) => ['name' => $priority->name, 'color' => $priority->color] + $rows[$priority->slug])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function byCustomer(): array
    {
        return $this->named('customer_id', Customer::class, 'No customer');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function byTeam(): array
    {
        return $this->named('team_id', Team::class, 'No team');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function byAgent(): array
    {
        return $this->named('assigned_to', User::class, 'Unassigned');
    }

    /**
     * Grouped figures labelled with model names (including soft-deleted ones), busiest first.
     *
     * @param  class-string<Model>  $model
     * @return array<int, array<string, mixed>>
     */
    private function named(string $column, string $model, string $emptyLabel): array
    {
        $rows = $this->groupedBy($column);
        $names = $model::withTrashed()->whereKey($rows->keys()->filter()->all())->pluck('name', 'id');

        return $rows
            ->map(fn (array $row, string $key) => ['name' => $key === '' ? $emptyLabel : ($names[$key] ?? "#{$key}")] + $row)
            ->sortBy([['resolved', 'desc'], ['open', 'desc'], ['name', 'asc']])
            ->values()
            ->all();
    }

    /**
     * @return Collection<string, int>
     */
    private function countBy(Builder $query, string $qualified): Collection
    {
        return $query->selectRaw("{$qualified} as group_key, COUNT(*) as total")
            ->groupBy($qualified)
            ->toBase()
            ->get()
            ->mapWithKeys(fn ($row) => [(string) $row->group_key => (int) $row->total]);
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
