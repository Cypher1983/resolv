<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreExternalTicketRequest;
use App\Models\Application;
use App\Models\Ticket;
use App\Notifications\TicketSubmitted;
use App\Services\TicketIntake;
use Illuminate\Http\JsonResponse;

class TicketController extends Controller
{
    public function __construct(private readonly TicketIntake $intake) {}

    /**
     * Create a ticket from an external website form, as a guest submission
     * filed under the system the API key belongs to.
     */
    public function store(StoreExternalTicketRequest $request): JsonResponse
    {
        /** @var Application $application */
        $application = $request->attributes->get('application');
        $validated = $request->validated();

        $ticket = Ticket::create([
            'subject'        => $validated['subject'],
            'description'    => $validated['description'],
            'category_id'    => $validated['category_id'] ?? null,
            'application_id' => $application->id,
            'priority'       => 'medium',
            'status'         => 'open',
            'guest_name'     => $validated['name'],
            'guest_email'    => $validated['email'],
            'user_id'        => null,
        ]);

        $this->intake->linkToCustomer($ticket, $validated['email'], $validated['name']);
        $this->intake->storeAttachments($ticket, $request->file('attachments', []));
        $this->intake->routeNewTicket($ticket);

        $ticket->notifyRequester(new TicketSubmitted($ticket));

        return response()->json([
            'data' => [
                'reference_id' => $ticket->reference_id,
                'status'       => $ticket->status,
                'subject'      => $ticket->subject,
                'track_url'    => $ticket->guestTrackUrl(),
                'created_at'   => $ticket->created_at?->toIso8601String(),
            ],
        ], 201);
    }
}
