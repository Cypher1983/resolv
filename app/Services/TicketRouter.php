<?php

namespace App\Services;

use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Collection;

class TicketRouter
{
    /**
     * Set the ticket's owning team and, when auto-assignment is enabled, its
     * assignee. Returns the assigned user, or null when the ticket is left in
     * its team's queue (or has no team at all).
     */
    public function route(Ticket $ticket): ?User
    {
        $team = $this->resolveTeam($ticket);

        if (! $team) {
            return null;
        }

        $agent = config('tickets.auto_assign.enabled')
            ? $this->pickAgent($team, $ticket->application_id)
            : null;

        // Quiet update: routing is recorded as its own activity entry, not as an edit by the requester.
        // Quiet updates skip the model's reset of escalation flags, so clear them here too.
        $ticket->updateQuietly(array_merge(
            ['team_id' => $team->id, 'assigned_to' => $agent?->id],
            $agent?->id !== $ticket->assigned_to ? ['escalated_at' => null, 'unassigned_escalated_at' => null] : [],
        ));
        $ticket->setRelation('team', $team);

        $agent?->forceFill(['last_assigned_at' => now()])->save();

        $this->logRouting($ticket, $team, $agent);

        return $agent;
    }

    /**
     * Record why the ticket landed where it did, attributed to the system.
     */
    private function logRouting(Ticket $ticket, Team $team, ?User $agent): void
    {
        $reason = match (true) {
            ! config('tickets.auto_assign.enabled') => 'Auto-assignment is disabled; left in the team queue',
            ! $agent => 'No available agent in the team; left in the team queue',
            (bool) $agent->supports_application => "Supports {$ticket->application?->name}; {$agent->open_tickets_count} open ticket(s)",
            default => "Fewest open tickets in the team ({$agent->open_tickets_count})",
        };

        activity('ticket')
            ->performedOn($ticket)
            ->causedByAnonymous()
            ->event('routed')
            ->withProperties([
                'team' => $team->name,
                'assignee' => $agent?->name,
                'reason' => $reason,
            ])
            ->log('Ticket routed');
    }

    /**
     * The team responsible for a ticket: the application's team, then the
     * category's team, then the first team linked to the ticket's customer.
     */
    public function resolveTeam(Ticket $ticket): ?Team
    {
        // Always reload: the category/application/customer may have just changed.
        $ticket->load(['application.team', 'category.team', 'customer.teams']);

        return $ticket->application?->team
            ?? $ticket->category?->team
            ?? $ticket->customer?->teams->sortBy('id')->first();
    }

    /**
     * The team member who should take the ticket. Members who support the
     * ticket's application are preferred; within that pool the one with the
     * fewest open tickets wins, then whoever was assigned longest ago.
     */
    public function pickAgent(Team $team, ?int $applicationId = null): ?User
    {
        $candidates = $this->candidates($team, $applicationId);

        if ($applicationId) {
            $specialists = $candidates->where('supports_application', true);

            if ($specialists->isNotEmpty()) {
                $candidates = $specialists;
            }
        }

        return $candidates
            ->sortBy([
                ['open_tickets_count', 'asc'],
                fn (User $a, User $b) => ($a->last_assigned_at?->getTimestamp() ?? 0) <=> ($b->last_assigned_at?->getTimestamp() ?? 0),
                ['id', 'asc'],
            ])
            ->first();
    }

    /**
     * Available team members with an eligible role, with their open ticket count.
     *
     * @return Collection<int, User>
     */
    private function candidates(Team $team, ?int $applicationId): Collection
    {
        $config = config('tickets.auto_assign');

        return $team->users()
            ->where('is_available', true)
            ->whereHas('roles', fn ($q) => $q->whereIn('name', $config['eligible_roles']))
            ->withCount(['assignedTickets as open_tickets_count' => fn ($q) => $q->whereIn('status', $config['open_statuses'])])
            ->when($applicationId, fn ($q) => $q->withExists([
                'supportedApplications as supports_application' => fn ($q) => $q->whereKey($applicationId),
            ]))
            ->get();
    }
}
