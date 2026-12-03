<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListTicketsRequest;
use App\Http\Requests\Api\StoreExternalTicketRequest;
use App\Http\Resources\IntegrationTicketDetailResource;
use App\Http\Resources\IntegrationTicketResource;
use App\Models\ApiKey;
use App\Models\Application;
use App\Models\Ticket;
use App\Notifications\TicketSubmitted;
use App\Services\TicketIntake;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TicketController extends Controller
{
    public function __construct(private readonly TicketIntake $intake) {}

    /**
     * List tickets across all systems for an integration, newest first.
     */
    public function index(ListTicketsRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $tickets = Ticket::query()
            ->with(['application:id,slug,name', 'customer:id,name', 'assignedAgent:id,name'])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['priority'] ?? null, fn ($query, $priority) => $query->where('priority', $priority))
            ->when($filters['application'] ?? null, fn ($query, $slug) => $query->whereHas(
                'application',
                fn ($query) => $query->where('slug', $slug),
            ))
            ->when(($filters['sla'] ?? null) === 'at-risk', fn ($query) => $query->slaAtRisk())
            ->latest()
            ->latest('id')
            ->paginate($filters['per_page'] ?? 25)
            ->withQueryString();

        return IntegrationTicketResource::collection($tickets);
    }

    /**
     * One ticket with its thread. Internal notes are included only for keys
     * with the tickets:read-internal scope.
     */
    public function show(Request $request, string $reference): IntegrationTicketDetailResource
    {
        /** @var ApiKey $apiKey */
        $apiKey = $request->attributes->get('api_key');

        $ticket = Ticket::query()
            ->with([
                'application:id,slug,name',
                'customer:id,name',
                'assignedAgent:id,name',
                'replies' => fn ($query) => $query
                    ->with('user.roles')
                    ->unless($apiKey->hasScope('tickets:read-internal'), fn ($query) => $query->where('is_internal', false)),
            ])
            ->where('reference_id', $reference)
            ->firstOrFail();

        return new IntegrationTicketDetailResource($ticket);
    }

    /**
     * Create a ticket from an external website form, as a guest submission
     * filed under the system the API key belongs to, or for an integration
     * key, the system named by its slug.
     */
    public function store(StoreExternalTicketRequest $request): JsonResponse
    {
        $validated = $request->validated();

        /** @var Application $application */
        $application = $request->isIntegration()
            ? Application::where('slug', $validated['application'])->firstOrFail()
            : $request->attributes->get('application');

        if (! $application->is_active) {
            return response()->json(['message' => 'This system is not accepting tickets.'], 403);
        }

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
