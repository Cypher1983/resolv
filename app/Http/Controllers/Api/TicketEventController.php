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
     * Record an integration's event as an internal note on the ticket. It is
     * a note only: the ticket's status, SLA and reminders are left alone and
     * nobody is notified.
     */
    public function store(StoreTicketEventRequest $request, string $reference): JsonResponse
    {
        /** @var ApiKey $apiKey */
        $apiKey = $request->attributes->get('api_key');
        $validated = $request->validated();

        $ticket = Ticket::where('reference_id', $reference)->firstOrFail();

        $body = ucfirst($validated['type']).': '.$validated['message'];

        if (! empty($validated['occurred_at'])) {
            $body .= "\n\nHappened at ".Carbon::parse($validated['occurred_at'])->toIso8601String();
        }

        // No user and internal: a combination only integration events have.
        $event = TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => null,
            'guest_name' => $apiKey->name,
            'guest_email' => null,
            'body' => $body,
            'is_internal' => true,
        ]);

        return response()->json([
            'data' => [
                'reference_id' => $ticket->reference_id,
                'type' => $validated['type'],
                'created_at' => $event->created_at?->toIso8601String(),
            ],
        ], 201);
    }
}
