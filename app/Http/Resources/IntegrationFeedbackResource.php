<?php

namespace App\Http\Resources;

use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A client's satisfaction rating on a ticket, as integrations see it: the
 * rating, the comment and which ticket it was for, without the requester's
 * contact details. url is the agent's ticket page in Resolv.
 *
 * @mixin Ticket
 */
class IntegrationFeedbackResource extends JsonResource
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
            'rating' => $this->csat_rating,
            'comment' => $this->csat_comment,
            'submitted_at' => $this->csat_submitted_at?->toIso8601String(),
            'application' => $this->application
                ? ['slug' => $this->application->slug, 'name' => $this->application->name]
                : null,
            'customer' => $this->customer
                ? ['id' => $this->customer->id, 'name' => $this->customer->name]
                : null,
            'url' => route('tickets.show', $this->resource),
        ];
    }
}
