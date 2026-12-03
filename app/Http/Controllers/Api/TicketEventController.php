<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreTicketEventRequest;
use App\Models\ApiKey;
use App\Models\Ticket;
use App\Models\TicketReply;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class TicketEventController extends Controller
{
    /**
     * Record an integration's event on the ticket, as an internal note unless
     * it says otherwise. It is a note only: the ticket's status, SLA and
     * reminders are left alone and nobody is notified.
     */
    public function store(StoreTicketEventRequest $request, string $reference): JsonResponse
    {
        /** @var ApiKey $apiKey */
        $apiKey = $request->attributes->get('api_key');
        $validated = $request->validated();

        $ticket = Ticket::where('reference_id', $reference)->firstOrFail();

        // The integration names the outage it means; a mismatch is the wrong ticket.
        if ($ticket->external_ref !== $validated['external_ref']) {
            return response()->json(['message' => 'This ticket was not opened for that external reference.'], 409);
        }

        $body = ucfirst($validated['type']).': '.$validated['body']
            ."\n\nHappened at ".Carbon::parse($validated['occurred_at'])->toIso8601String();

        // A retry of the same event gets the note it already added.
        $existing = $ticket->replies()
            ->where('source', TicketReply::SOURCE_INTEGRATION)
            ->where('guest_name', $apiKey->name)
            ->where('body', $body)
            ->first();

        if ($existing) {
            return $this->eventResponse($ticket, $validated['type'], $existing, 200);
        }

        $event = TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => null,
            'guest_name' => $apiKey->name,
            'guest_email' => null,
            'source' => TicketReply::SOURCE_INTEGRATION,
            'body' => $body,
            'is_internal' => $request->isInternal(),
        ]);

        return $this->eventResponse($ticket, $validated['type'], $event, 201);
    }

    private function eventResponse(Ticket $ticket, string $type, TicketReply $event, int $status): JsonResponse
    {
        return response()->json([
            'data' => [
                'reference_id' => $ticket->reference_id,
                'type' => $type,
                'ticket_status' => $ticket->status,
                'created_at' => $event->created_at?->toIso8601String(),
            ],
        ], $status);
    }
}
