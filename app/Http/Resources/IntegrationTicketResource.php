<?php

namespace App\Http\Resources;

use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A ticket as integrations see it in a list, per the WatchTowerX contract:
 * no description and no requester contact details. url is the agent's
 * ticket page in Resolv, not the guest tracking link.
 *
 * @mixin Ticket
 */
class IntegrationTicketResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'reference_id' => $this->reference_id,
            'subject' => $this->subject,
            'status' => $this->status,
            'priority' => $this->priority,
            'application' => $this->application
                ? ['slug' => $this->application->slug, 'name' => $this->application->name]
                : null,
            'customer' => $this->customer
                ? ['id' => $this->customer->id, 'name' => $this->customer->name]
                : null,
            'assignee' => $this->assignedAgent ? ['name' => $this->assignedAgent->name] : null,
            'team' => $this->team ? ['name' => $this->team->name] : null,
            'source' => $this->source,
            'created_at' => $this->created_at?->toIso8601String(),
            'first_replied_at' => $this->first_replied_at?->toIso8601String(),
            'sla_due_at' => $this->sla_due_at?->toIso8601String(),
            'sla_breached_at' => $this->sla_breached_at?->toIso8601String(),
            'url' => route('tickets.show', $this->resource),
        ];
    }
}
