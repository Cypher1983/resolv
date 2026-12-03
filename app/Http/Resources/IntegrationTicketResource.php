<?php

namespace App\Http\Resources;

use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A ticket as integrations see it in a list: no requester contact details
 * and no description.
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
            'customer' => $this->customer?->name,
            'assignee' => $this->assignedAgent?->name,
            'sla' => [
                'due_at' => $this->sla_due_at?->toIso8601String(),
                'breached_at' => $this->sla_breached_at?->toIso8601String(),
                'paused' => $this->sla_paused_at !== null,
            ],
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
