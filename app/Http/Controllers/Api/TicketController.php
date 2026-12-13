<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListTicketsRequest;
use App\Http\Requests\Api\StoreExternalTicketRequest;
use App\Http\Requests\Api\UpdateIntegrationTicketRequest;
use App\Http\Resources\IntegrationTicketDetailResource;
use App\Http\Resources\IntegrationTicketResource;
use App\Models\ApiKey;
use App\Models\Application;
use App\Models\Ticket;
use App\Notifications\TicketPriorityChanged;
use App\Notifications\TicketSubmitted;
use App\Services\TicketAssigner;
use App\Services\TicketIntake;
use App\Services\TicketStatusChanger;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Activitylog\Support\CauserResolver;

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
     * Assign a ticket or change its status or priority on behalf of the staff
     * member named in acting_as, the way the web app does it: the same
     * notifications go out and the ticket's history shows that person.
     */
    public function update(
        UpdateIntegrationTicketRequest $request,
        string $reference,
        TicketStatusChanger $statusChanger,
        TicketAssigner $assigner,
        CauserResolver $causer,
    ): JsonResponse {
        $validated = $request->validated();
        $ticket = Ticket::where('reference_id', $reference)->firstOrFail();

        $actor = $request->staffByEmail($validated['acting_as']);

        if (! $actor?->can('tickets.update')) {
            return response()->json(['message' => 'acting_as must be a Resolv admin or agent who may update tickets.'], 403);
        }

        $causer->withCauser($actor, function () use ($validated, $request, $ticket, $statusChanger, $assigner) {
            if (array_key_exists('status', $validated)) {
                $statusChanger->change($ticket, $validated['status']);
            }

            if (array_key_exists('priority', $validated) && $validated['priority'] !== $ticket->priority) {
                $previousPriority = $ticket->priority;
                $ticket->update(['priority' => $validated['priority']]);
                $ticket->assignedAgent?->notify(new TicketPriorityChanged($ticket, $previousPriority, $validated['priority']));
            }

            if (array_key_exists('assignee', $validated)) {
                $assignee = $validated['assignee'] === null ? null : $request->staffByEmail($validated['assignee']);
                $assigner->assign($ticket, $assignee);
            }
        });

        $ticket->load(['application:id,slug,name', 'customer:id,name', 'assignedAgent:id,name', 'team:id,name']);

        return (new IntegrationTicketResource($ticket))->response();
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
            return $this->ticketResponse($existing, 200, $request->isIntegration());
        }

        try {
            $ticket = Ticket::create([
                'subject' => $validated['subject'],
                'description' => $validated['description'],
                'category_id' => $validated['category_id'] ?? null,
                'application_id' => $application->id,
                'priority' => $validated['priority'] ?? 'medium',
                'status' => 'open',
                'guest_name' => $validated['name'] ?? null,
                'guest_email' => $validated['email'] ?? null,
                'user_id' => null,
                'source' => $validated['source'] ?? null,
                'external_ref' => $validated['external_ref'] ?? null,
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            // A simultaneous retry opened it first.
            $existing = $this->findBySourceRef($validated) ?? throw $exception;

            return $this->ticketResponse($existing, 200, $request->isIntegration());
        }

        $this->intake->linkToCustomer($ticket, $validated['email'] ?? null, $validated['name'] ?? null);

        // An integration's ticket belongs to the system's only customer, when it has just one.
        if ($request->isIntegration() && ! $ticket->customer_id) {
            $this->linkToOnlyCustomer($ticket, $application);
        }

        $this->intake->storeAttachments($ticket, $request->file('attachments', []));
        $this->intake->routeNewTicket($ticket);

        // WatchTowerX opens tickets for outages it detects; nobody needs a confirmation of that.
        if ($ticket->source !== Ticket::SOURCE_WATCHTOWERX) {
            $ticket->notifyRequester(new TicketSubmitted($ticket));
        }

        return $this->ticketResponse($ticket, 201, $request->isIntegration());
    }

    private function linkToOnlyCustomer(Ticket $ticket, Application $application): void
    {
        $customers = $application->customers()->limit(2)->get();

        if ($customers->count() !== 1) {
            return;
        }

        $ticket->update(['customer_id' => $customers->first()->id]);
        $this->intake->notifyCustomerTeams($ticket, $customers->first());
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

    /**
     * An integration also gets the ticket's staff page, for its own links.
     */
    private function ticketResponse(Ticket $ticket, int $status, bool $forIntegration = false): JsonResponse
    {
        return response()->json([
            'data' => [
                'reference_id' => $ticket->reference_id,
                'status' => $ticket->status,
                'subject' => $ticket->subject,
                'track_url' => $ticket->guestTrackUrl(),
                'created_at' => $ticket->created_at?->toIso8601String(),
                ...($forIntegration ? ['url' => route('tickets.show', $ticket)] : []),
            ],
        ], $status);
    }
}
