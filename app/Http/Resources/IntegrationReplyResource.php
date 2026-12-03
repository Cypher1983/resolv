<?php

namespace App\Http\Resources;

use App\Models\TicketReply;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One message in a ticket's thread, as integrations see it: the author's
 * name and type, never their email.
 *
 * @mixin TicketReply
 */
class IntegrationReplyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'author_name' => $this->author_name,
            'author_type' => $this->authorType(),
            'body' => $this->body,
            'is_internal' => $this->is_internal,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    private function authorType(): string
    {
        if (! $this->user) {
            // Guests cannot post internal notes; integration events are the only ones.
            return $this->is_internal ? 'integration' : 'guest';
        }

        return $this->user->isStaff() ? 'agent' : 'customer';
    }
}
