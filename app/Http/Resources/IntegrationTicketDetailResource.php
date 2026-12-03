<?php

namespace App\Http\Resources;

use App\Models\Ticket;
use Illuminate\Http\Request;

/**
 * One ticket with its description and thread. Load the thread already
 * filtered: internal notes only for keys allowed to read them.
 *
 * @mixin Ticket
 */
class IntegrationTicketDetailResource extends IntegrationTicketResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'description' => $this->description,
            'thread' => IntegrationReplyResource::collection($this->replies),
        ];
    }
}
