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
            'author' => $this->author_name,
            'author_type' => $this->authorType(),
            'is_internal' => $this->is_internal,
            'body' => $this->body,
            'created_at' => $this->created_at?->toIso8601String(),
            // Names and sizes only: no download link leaves Resolv.
            'attachments' => $this->attachments->map(fn ($attachment) => [
                'name' => $attachment->original_name,
                'size' => $attachment->size,
            ])->values(),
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
