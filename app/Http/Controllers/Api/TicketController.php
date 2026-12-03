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
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function __construct(private readonly TicketIntake $intake) {}

    /**
     * List open and pending tickets on active systems for an integration,
     * SLA due soonest first.
     */
    public function index(ListTicketsRequest $request): JsonResponse
    {
        $filters = $request->validated();

        $tickets = Ticket::query()
            ->with(['application:id,slug,name', 'customer:id,name', 'assignedAgent:id,name', 'team:id,name'])
            // Only tickets on active systems.
            ->whereHas('application', fn ($query) => $query
                ->where('is_active', true)
                ->when($filters['application'] ?? null, fn ($query, $slugs) => $query->whereIn('slug', $slugs)))
            ->whereIn('status', $filters['status'] ?? ['open', 'pending'])
            ->when($filters['priority'] ?? null, fn ($query, $priorities) => $query->whereIn('priority', $priorities))
            ->when(($filters['sla'] ?? null) === 'at-risk', fn ($query) => $query->slaAtRisk())
            ->when(($filters['sla'] ?? null) === 'breached', fn ($query) => $query->slaBreached())
            // SLA due soonest first; tickets without an SLA last, newest first.
            ->orderByRaw('sla_due_at is null')
            ->orderBy('sla_due_at')
            ->latest()
            ->latest('id')
            ->paginate($filters['per_page'] ?? 50);

        return response()->json([
            'data' => IntegrationTicketResource::collection($tickets->items()),
            'meta' => [
                'page' => $tickets->currentPage(),
                'per_page' => $tickets->perPage(),
                'total' => $tickets->total(),
                'last_page' => $tickets->lastPage(),
            ],
        ]);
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
                'team:id,name',
                'user:id,name,email',
                'replies' => fn ($query) => $query
                    ->with(['user.roles', 'attachments:id,ticket_reply_id,original_name,size'])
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

        // A retry for the same source and external reference gets the ticket it already opened.
        $existing = $this->findBySourceRef($validated);

        if ($existing) {
            return $this->ticketResponse($existing, 200);
        }

        try {
            $ticket = Ticket::create([
                'subject'        => $validated['subject'],
                'description'    => $validated['description'],
                'category_id'    => $validated['category_id'] ?? null,
                'application_id' => $application->id,
                'priority'       => $validated['priority'] ?? 'medium',
                'status'         => 'open',
                'guest_name'     => $validated['name'],
                'guest_email'    => $validated['email'],
                'user_id'        => null,
                'source'         => $validated['source'] ?? null,
                'external_ref'   => $validated['external_ref'] ?? null,
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            // A simultaneous retry opened it first.
            $existing = $this->findBySourceRef($validated) ?? throw $exception;

            return $this->ticketResponse($existing, 200);
        }

        $this->intake->linkToCustomer($ticket, $validated['email'], $validated['name']);
        $this->intake->storeAttachments($ticket, $request->file('attachments', []));
        $this->intake->routeNewTicket($ticket);

        // WatchTowerX opens tickets for outages it detects; nobody needs a confirmation of that.
        if ($ticket->source !== Ticket::SOURCE_WATCHTOWERX) {
            $ticket->notifyRequester(new TicketSubmitted($ticket));
        }

        return $this->ticketResponse($ticket, 201);
    }

    /**
     * The ticket already opened for this source and external reference, deleted ones included.
     *
     * @param  array<string, mixed>  $validated
     */
    private function findBySourceRef(array $validated): ?Ticket
    {
        if (empty($validated['source']) || empty($validated['external_ref'])) {
            return null;
        }

        return Ticket::withTrashed()
            ->where('source', $validated['source'])
            ->where('external_ref', $validated['external_ref'])
            ->first();
    }

    private function ticketResponse(Ticket $ticket, int $status): JsonResponse
    {
        return response()->json([
            'data' => [
                'reference_id' => $ticket->reference_id,
                'status'       => $ticket->status,
                'subject'      => $ticket->subject,
                'track_url'    => $ticket->guestTrackUrl(),
                'created_at'   => $ticket->created_at?->toIso8601String(),
            ],
        ], $status);
    }
}
