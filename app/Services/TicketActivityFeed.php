<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Activity;

/**
 * Recent ticket events for integrations, read from the tickets' activity log:
 * opened, assigned (by a person or by routing), unassigned, status changed and
 * priority changed. Newest first; tickets on inactive systems are left out.
 */
class TicketActivityFeed
{
    public const TYPE_OPENED = 'opened';

    public const TYPE_ASSIGNED = 'assigned';

    public const TYPE_UNASSIGNED = 'unassigned';

    public const TYPE_STATUS = 'status';

    public const TYPE_PRIORITY = 'priority';

    /** The activity entries that can yield an event; tag and escalation entries never do. */
    private const EVENTS = ['created', 'updated', 'routed'];

    /**
     * @param  list<string>|null  $applications  slugs; null for every active system
     * @return Collection<int, array<string, mixed>>
     */
    public function since(Carbon $since, ?array $applications, int $limit): Collection
    {
        $activities = Activity::query()
            ->inLog('ticket')
            ->whereIn('event', self::EVENTS)
            ->where('created_at', '>=', $since)
            ->whereHasMorph('subject', [Ticket::class], fn (Builder $query) => $query
                ->whereHas('application', fn (Builder $query) => $query
                    ->where('is_active', true)
                    ->when($applications, fn (Builder $query, array $slugs) => $query->whereIn('slug', $slugs))))
            ->with([
                'subject' => fn ($query) => $query->with('application:id,slug,name'),
                'causer' => fn ($query) => $query->withTrashed(),
            ])
            ->latest()
            ->latest('id')
            // One entry can hold several changes, so this bounds the work, not the result.
            ->limit($limit)
            ->get();

        $agents = $this->agentNames($activities);

        return $activities
            ->flatMap(fn (Activity $activity) => $this->events($activity, $agents))
            ->take($limit)
            ->values();
    }

    /**
     * @param  Collection<int, string>  $agents  names keyed by user id
     * @return list<array<string, mixed>>
     */
    private function events(Activity $activity, Collection $agents): array
    {
        /** @var Ticket $ticket */
        $ticket = $activity->subject;
        $event = fn (string $type, mixed $from = null, mixed $to = null) => [
            'type' => $type,
            'at' => $activity->created_at->toIso8601String(),
            'reference_id' => $ticket->reference_id,
            'subject' => $ticket->subject,
            'application' => $ticket->application
                ? ['slug' => $ticket->application->slug, 'name' => $ticket->application->name]
                : null,
            // Null when the system or an integration made the change.
            'actor' => $activity->causer?->name,
            'from' => $from,
            'to' => $to,
            'url' => route('tickets.show', $ticket),
        ];

        if ($activity->event === 'created') {
            // The priority it was opened with, not the one it has now.
            return [$event(self::TYPE_OPENED, null, $activity->attribute_changes?->get('attributes')['priority'] ?? $ticket->priority)];
        }

        if ($activity->event === 'routed') {
            $assignee = $activity->getProperty('assignee');

            return $assignee === null ? [] : [$event(self::TYPE_ASSIGNED, null, $assignee)];
        }

        $old = $activity->attribute_changes?->get('old') ?? [];
        $new = $activity->attribute_changes?->get('attributes') ?? [];
        $events = [];

        if (array_key_exists('assigned_to', $new)) {
            $from = $agents[$old['assigned_to'] ?? null] ?? null;
            $events[] = $new['assigned_to'] === null
                ? $event(self::TYPE_UNASSIGNED, $from)
                : $event(self::TYPE_ASSIGNED, $from, $agents[$new['assigned_to']] ?? "#{$new['assigned_to']}");
        }

        if (array_key_exists('status', $new)) {
            $events[] = $event(self::TYPE_STATUS, $old['status'] ?? null, $new['status']);
        }

        if (array_key_exists('priority', $new)) {
            $events[] = $event(self::TYPE_PRIORITY, $old['priority'] ?? null, $new['priority']);
        }

        return $events;
    }

    /**
     * Names of every agent an assignment change mentions, including ones deleted since.
     *
     * @param  Collection<int, Activity>  $activities
     * @return Collection<int, string>
     */
    private function agentNames(Collection $activities): Collection
    {
        $ids = $activities
            ->flatMap(fn (Activity $activity) => [
                $activity->attribute_changes?->get('old')['assigned_to'] ?? null,
                $activity->attribute_changes?->get('attributes')['assigned_to'] ?? null,
            ])
            ->filter()
            ->unique();

        return $ids->isEmpty() ? collect() : User::withTrashed()->whereIn('id', $ids)->pluck('name', 'id');
    }
}
