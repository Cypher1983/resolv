<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Priority;
use App\Models\Tag;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\User;
use App\Notifications\TicketAssigned;
use App\Notifications\TicketClosed;
use App\Notifications\TicketCreated;
use App\Notifications\TicketLinkedToCustomer;
use App\Notifications\TicketPriorityChanged;
use App\Notifications\TicketSubmitted;
use App\Notifications\TicketUnassigned;
use App\Services\SlaClock;
use App\Services\TicketRouter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TicketController extends Controller
{
    public function __construct(private readonly TicketRouter $router) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $query = Ticket::with([
            'user:id,name,email',
            'category:id,name,color,team_id',
            'category.team:id,name,color',
            'application:id,name,color',
            'team:id,name,color',
            'prioritySetting:id,name,slug,color,time_to_resolve',
            'assignedAgent:id,name',
            'tags:id,name,color',
            'customer:id,name',
            'customer.prioritySlas',
        ])->forUser($user);

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $this->applyListFilters($query, $request, $user);

        if ($request->input('sort') === 'due') {
            // Soonest deadline first; tickets without an SLA go last.
            $query->orderByRaw('sla_due_at IS NULL')->orderBy('sla_due_at');
        } else {
            $query->latest();
        }

        $clock = new SlaClock;
        $tickets = $query->paginate(20)->withQueryString()
            ->through(fn (Ticket $ticket) => $ticket->setAttribute('sla', $clock->status($ticket)));

        // Status counts for tabs, scoped to the currently active non-status filters
        $countBase = Ticket::forUser($user);
        $this->applyListFilters($countBase, $request, $user);

        $counts = [
            'all'      => (clone $countBase)->count(),
            'open'     => (clone $countBase)->where('status', 'open')->count(),
            'pending'  => (clone $countBase)->where('status', 'pending')->count(),
            'resolved' => (clone $countBase)->where('status', 'resolved')->count(),
            'closed'   => (clone $countBase)->where('status', 'closed')->count(),
        ];

        return Inertia::render('Tickets/Index', [
            'tickets'    => $tickets,
            'counts'     => $counts,
            'categories' => Category::orderBy('name')->get(['id', 'name', 'color']),
            'applications' => Application::where('is_active', true)->orderBy('name')->get(['id', 'name', 'color']),
            'agents'     => $user->isStaff()
                ? User::whereHas('roles', fn($q) => $q->whereIn('name', ['agent', 'admin'])->where('guard_name', 'web'))->get(['id', 'name'])
                : [],
            'customers'  => $user->isStaff() ? Customer::orderBy('name')->get(['id', 'name']) : [],
            'teams'      => $user->isStaff() ? Team::orderBy('name')->get(['id', 'name', 'color']) : [],
            'queueCounts' => $user->isStaff() ? $this->queueCounts($user) : [],
            'priorities' => $this->priorities(),
            'filters'    => $request->only(['status', 'priority', 'category_id', 'application_id', 'assigned_to', 'customer_id', 'team_id', 'queue', 'sort', 'search']),
        ]);
    }

    /**
     * Filters shared by the ticket list and its status tab counts (everything except status).
     */
    private function applyListFilters(Builder $query, Request $request, User $user): void
    {
        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('application_id')) {
            $query->where('application_id', $request->application_id);
        }

        if ($request->filled('assigned_to') && $user->isStaff()) {
            $query->where('assigned_to', $request->assigned_to);
        }

        if ($request->filled('customer_id') && $user->isStaff()) {
            $query->where('customer_id', $request->customer_id);
        }

        if ($request->filled('team_id') && $user->isStaff()) {
            $query->where('team_id', $request->team_id);
        }

        if ($user->isStaff()) {
            $this->applyQueue($query, $request->string('queue')->value(), $user);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('subject', 'like', "%{$search}%")
                    ->orWhere('reference_id', 'like', "%{$search}%");
            });
        }
    }

    /**
     * Active applications a user may log a ticket against. Customers linked to a
     * company with its own systems only see those; everyone else sees them all.
     */
    private function selectableApplications(User $user): Builder
    {
        $query = Application::where('is_active', true)->orderBy('name');

        if (! $user->isCustomer()) {
            return $query;
        }

        $customerAppIds = $user->customer?->applications()->pluck('applications.id');

        return $customerAppIds?->isNotEmpty()
            ? $query->whereIn('id', $customerAppIds)
            : $query;
    }

    /**
     * Staff who can be assigned tickets, with their current workload for the assign picker.
     */
    private function assignableStaff(): Collection
    {
        return User::whereHas('roles', fn($q) => $q->whereIn('name', ['admin', 'agent'])->where('guard_name', 'web'))
            ->withCount(['assignedTickets as open_tickets_count' => fn($q) => $q->whereIn('status', config('tickets.auto_assign.open_statuses'))])
            ->with('teams:id')
            ->orderBy('name')
            ->get(['id', 'name', 'is_available'])
            ->map(fn(User $agent) => [
                'id'                 => $agent->id,
                'name'               => $agent->name,
                'is_available'       => $agent->is_available,
                'open_tickets_count' => $agent->open_tickets_count,
                'team_ids'           => $agent->teams->pluck('id'),
            ]);
    }

    /**
     * Staff work queues: tickets assigned to me, owned by any of my teams, or not yet assigned.
     */
    private function applyQueue(Builder $query, ?string $queue, User $user): void
    {
        match ($queue) {
            'mine'       => $query->where('assigned_to', $user->id),
            'team'       => $query->whereIn('team_id', $user->teams()->pluck('teams.id')),
            'unassigned' => $query->whereNull('assigned_to'),
            default      => null,
        };
    }

    /**
     * Active (open/pending) ticket totals per staff queue, for the queue tab badges.
     */
    private function queueCounts(User $user): array
    {
        return collect(['mine', 'team', 'unassigned'])
            ->mapWithKeys(function (string $queue) use ($user) {
                $query = Ticket::whereIn('status', ['open', 'pending']);
                $this->applyQueue($query, $queue, $user);

                return [$queue => $query->count()];
            })
            ->all();
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Tickets/Create', [
            'categories' => Category::orderBy('name')->get(['id', 'name', 'color']),
            'applications' => $this->selectableApplications($request->user())->get(['id', 'name', 'color']),
            'priorities' => $this->priorities(),
            'canSubmitAsGuest' => $request->user()->isStaff(),
        ]);
    }

    public function storeGuest(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'email'         => ['required', 'email', 'max:255'],
            'subject'       => ['required', 'string', 'max:255'],
            'description'   => ['required', 'string'],
            'category_id'   => ['nullable', 'exists:categories,id'],
            'application_id' => ['nullable', Rule::exists('applications', 'id')->where('is_active', true)],
            'attachments'   => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:pdf,doc,docx,xls,xlsx,csv,txt,jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $ticket = Ticket::create([
            'subject'     => $validated['subject'],
            'description' => $validated['description'],
            'category_id' => $validated['category_id'] ?? null,
            'application_id' => $validated['application_id'] ?? null,
            'priority'    => 'medium',
            'status'      => 'open',
            'guest_name'  => $validated['name'],
            'guest_email' => $validated['email'],
            'user_id'     => null,
        ]);

        $this->linkToCustomer($ticket, $validated['email'], $validated['name']);

        $this->storeAttachments($request, $ticket);

        $this->routeNewTicket($ticket);
        $ticket->notifyRequester(new TicketSubmitted($ticket));

        return redirect(
            URL::temporarySignedRoute('guest.tickets.submitted', now()->addDays(90), ['ticket' => $ticket->id])
        );
    }

    public function guestSubmitted(Ticket $ticket): Response
    {
        return Inertia::render('Tickets/Submitted', [
            'ticket' => [
                'reference_id' => $ticket->reference_id,
                'subject' => $ticket->subject,
            ],
            'trackUrl' => $ticket->guestTrackUrl(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $asGuest = $request->boolean('as_guest') && $request->user()->isStaff();

        $validated = $request->validate([
            'subject'       => ['required', 'string', 'max:255'],
            'description'   => ['required', 'string'],
            'category_id'   => ['nullable', 'exists:categories,id'],
            'application_id' => ['nullable', Rule::in($this->selectableApplications($request->user())->pluck('id'))],
            'priority'      => ['nullable', Rule::in($this->prioritySlugs())],
            'guest_name'    => [$asGuest ? 'required' : 'nullable', 'string', 'max:255'],
            'guest_email'   => [$asGuest ? 'required' : 'nullable', 'email', 'max:255'],
            'attachments'   => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:pdf,doc,docx,xls,xlsx,csv,txt,jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $ticket = Ticket::create([
            'subject'        => $validated['subject'],
            'description'    => $validated['description'],
            'category_id'    => $validated['category_id'] ?? null,
            'application_id' => $validated['application_id'] ?? null,
            'priority'       => $request->user()->isCustomer() ? 'medium' : ($validated['priority'] ?? 'medium'),
            'user_id'        => $asGuest ? null : $request->user()->id,
            'guest_name'     => $asGuest ? $validated['guest_name'] : null,
            'guest_email'    => $asGuest ? $validated['guest_email'] : null,
            'status'         => 'open',
        ]);

        $this->linkToCustomer(
            $ticket,
            $asGuest ? $validated['guest_email'] : $request->user()->email,
            $asGuest ? $validated['guest_name'] : $request->user()->name,
        );

        $this->storeAttachments($request, $ticket, $asGuest ? null : $request->user()->id);

        $this->routeNewTicket($ticket);
        $ticket->notifyRequester(new TicketSubmitted($ticket));

        return redirect()->route('tickets.show', $ticket)
            ->with('success', 'Ticket created successfully.');
    }

    public function show(Request $request, Ticket $ticket): Response
    {
        $user = $request->user();

        if (! $ticket->isViewableBy($user)) {
            abort(403);
        }

        $ticket->load([
            'user:id,name,email',
            'category:id,name,color,team_id',
            'category.team:id,name,color',
            'application:id,name,color',
            'team:id,name,color',
            'prioritySetting:id,name,slug,color,time_to_resolve',
            'assignedAgent:id,name,email',
            'tags:id,name,color',
            'customer:id,name,type',
            'customer.prioritySlas',
            'attachments:id,ticket_id,original_name,path,mime_type,size,uploaded_by,created_at',
            'attachments.uploader:id,name',
            'replies.user:id,name,email',
            'replies.user.roles:id,name',
            'replies.attachments:id,ticket_id,ticket_reply_id,original_name,path,mime_type,size,uploaded_by,created_at',
            'replies.attachments.uploader:id,name',
        ]);

        $canLinkCustomer = $user->can('tickets.link-customer');

        $requesterContact = $canLinkCustomer && $ticket->requester_email
            ? CustomerContact::whereRaw('LOWER(email) = ?', [strtolower($ticket->requester_email)])
                ->with('customer:id,name')
                ->first()
            : null;

        return Inertia::render('Tickets/Show', [
            'ticket'     => $ticket,
            'categories' => Category::orderBy('name')->get(['id', 'name', 'color']),
            'applications' => Application::where('is_active', true)
                ->orWhere('id', $ticket->application_id)
                ->orderBy('name')
                ->get(['id', 'name', 'color']),
            'agents'     => $user->isStaff() ? $this->assignableStaff() : [],
            'tags'       => Tag::orderBy('name')->get(['id', 'name', 'color']),
            'priorities' => $this->priorities(),
            'canLinkCustomer' => $canLinkCustomer,
            'customers'  => $canLinkCustomer ? Customer::orderBy('name')->get(['id', 'name', 'type']) : [],
            'requesterLinkedCustomer' => $requesterContact?->customer,
            'activity'   => $user->isStaff() ? $this->activityTimeline($ticket) : [],
            'sla'        => (new SlaClock)->status($ticket),
        ]);
    }

    public function downloadAttachment(Request $request, Ticket $ticket, TicketAttachment $attachment)
    {
        $user = $request->user();

        if (! $ticket->isViewableBy($user)) {
            abort(403);
        }

        abort_unless($attachment->ticket_id === $ticket->id, 404);

        if ($attachment->ticket_reply_id && $attachment->reply?->is_internal && ! $user->isStaff()) {
            abort(403);
        }

        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }

    public function updateStatus(Request $request, Ticket $ticket): RedirectResponse
    {
        $request->validate([
            'status' => ['required', 'in:open,pending,resolved,closed'],
        ]);

        if ($request->user()->isCustomer() && $ticket->user_id !== $request->user()->id) {
            abort(403);
        }

        $updates = ['status' => $request->status];
        $wasClosed = $ticket->status === 'closed';

        if ($request->status === 'resolved' && ! $ticket->resolved_at) {
            $updates['resolved_at'] = now();
        }

        if ($request->status === 'closed' && ! $ticket->closed_at) {
            $updates['closed_at'] = now();
        }

        // Reopening clears the resolved date (as a customer reply does), so resolving again
        // records the new date: reports and auto-close both go by it.
        if (in_array($request->status, ['open', 'pending'], true)) {
            $updates['resolved_at'] = null;
        }

        $ticket->update($updates);

        if ($request->status === 'closed' && ! $wasClosed) {
            $ticket->notifyRequester(new TicketClosed($ticket));
        }

        return back()->with('success', 'Ticket status updated.');
    }

    public function assign(Request $request, Ticket $ticket): RedirectResponse
    {
        if (! $request->user()->can('tickets.update')) {
            abort(403);
        }

        $request->validate([
            'assigned_to' => ['nullable', 'exists:users,id'],
        ]);

        $previousAssignee = $ticket->assigned_to;

        $ticket->update(['assigned_to' => $request->assigned_to]);

        if ($request->assigned_to && $request->assigned_to != $previousAssignee) {
            $ticket->assignedAgent?->forceFill(['last_assigned_at' => now()])->save();
            $ticket->assignedAgent?->notify(new TicketAssigned($ticket));

            if ($previousAssignee) {
                User::find($previousAssignee)?->notify(new TicketUnassigned($ticket));
            }
        }

        return back()->with('success', 'Ticket assigned.');
    }

    public function update(Request $request, Ticket $ticket): RedirectResponse
    {
        if (! $request->user()->can('tickets.update')) {
            abort(403);
        }

        $validated = $request->validate([
            'subject'        => ['sometimes', 'string', 'max:255'],
            'category_id'    => ['nullable', 'exists:categories,id'],
            'application_id' => ['nullable', 'exists:applications,id'],
            'priority'       => ['sometimes', Rule::in($this->prioritySlugs())],
            'tag_ids'        => ['nullable', 'array'],
            'tag_ids.*'   => ['exists:tags,id'],
        ]);

        $previousPriority = $ticket->priority;

        $ticket->update($validated);

        if (array_key_exists('tag_ids', $validated)) {
            $tagChanges = $ticket->tags()->sync($validated['tag_ids'] ?? []);

            if ($tagChanges['attached'] || $tagChanges['detached']) {
                activity('ticket')
                    ->performedOn($ticket)
                    ->event('tags_updated')
                    ->withProperties([
                        'added'   => Tag::whereIn('id', $tagChanges['attached'])->pluck('name'),
                        'removed' => Tag::whereIn('id', $tagChanges['detached'])->pluck('name'),
                    ])
                    ->log('Tags updated');
            }
        }

        if (array_key_exists('priority', $validated) && $validated['priority'] !== $previousPriority) {
            $ticket->assignedAgent?->notify(new TicketPriorityChanged($ticket, $previousPriority, $validated['priority']));
        }

        // A ticket nobody has picked up yet follows its new category/application to the right team.
        if (! $ticket->assigned_to && $ticket->wasChanged(['category_id', 'application_id'])) {
            $this->router->route($ticket)?->notify(new TicketAssigned($ticket));
        }

        return back()->with('success', 'Ticket updated.');
    }

    public function linkCustomer(Request $request, Ticket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'confirmed'   => ['nullable', 'boolean'],
        ]);

        $customer = Customer::findOrFail($validated['customer_id']);

        $contact = $ticket->requester_email
            ? CustomerContact::whereRaw('LOWER(email) = ?', [strtolower($ticket->requester_email)])->first()
            : null;

        $movesContact = $contact && $contact->customer_id && $contact->customer_id !== $customer->id;

        if ($movesContact && ! $request->boolean('confirmed')) {
            return back()->with('confirm', [
                'message'  => "{$contact->name} ({$contact->email}) is already linked to {$contact->customer->name}. Linking this ticket to {$customer->name} will move that contact — and all of their tickets — to {$customer->name}. Continue?",
                'resubmit' => [
                    'url'  => route('tickets.customer.link', $ticket->id),
                    'data' => ['customer_id' => $customer->id, 'confirmed' => true],
                ],
            ]);
        }

        if ($movesContact) {
            $contact->update(['customer_id' => $customer->id]);
        }

        $ticket->update(['customer_id' => $customer->id]);

        if ($ticket->requester_email) {
            $this->addCustomerContact($customer, $ticket->requester_email, $ticket->requester_name);
        }

        $this->notifyCustomerTeams($ticket, $customer);

        return back()->with('success', 'Customer linked to ticket.');
    }

    public function unlinkCustomer(Request $request, Ticket $ticket): RedirectResponse
    {
        $ticket->update(['customer_id' => null]);

        return back()->with('success', 'Customer unlinked from ticket.');
    }

    public function destroy(Request $request, Ticket $ticket): RedirectResponse
    {
        if (! $request->user()->can('tickets.delete')) {
            abort(403);
        }

        $ticket->delete();

        return redirect()->route('tickets.index')->with('success', 'Ticket deleted.');
    }

    private function activityTimeline(Ticket $ticket): Collection
    {
        $activities = $ticket->activitiesAsSubject()
            ->with(['causer' => fn($q) => $q->withTrashed()])
            ->latest()
            ->latest('id')
            ->get();

        $changed = fn(string $key) => $activities
            ->flatMap(fn($a) => [$a->attribute_changes?->get('old')[$key] ?? null, $a->attribute_changes?->get('attributes')[$key] ?? null])
            ->filter()
            ->unique();

        // Resolve stored IDs/slugs to display names, including records deleted since.
        $lookups = [
            'assigned_to'    => User::withTrashed()->whereIn('id', $changed('assigned_to'))->pluck('name', 'id'),
            'category_id'    => Category::withTrashed()->whereIn('id', $changed('category_id'))->pluck('name', 'id'),
            'application_id' => Application::withTrashed()->whereIn('id', $changed('application_id'))->pluck('name', 'id'),
            'team_id'        => Team::withTrashed()->whereIn('id', $changed('team_id'))->pluck('name', 'id'),
            'customer_id'    => Customer::withTrashed()->whereIn('id', $changed('customer_id'))->pluck('name', 'id'),
            'priority'       => Priority::withTrashed()->whereIn('slug', $changed('priority'))->pluck('name', 'slug'),
        ];

        $labels = [
            'subject'        => 'Subject',
            'status'         => 'Status',
            'priority'       => 'Priority',
            'category_id'    => 'Category',
            'application_id' => 'System/Application',
            'team_id'        => 'Team',
            'assigned_to'    => 'Assignee',
            'customer_id'    => 'Customer',
        ];

        $display = fn(string $field, $value) => $value === null
            ? null
            : (isset($lookups[$field]) ? ($lookups[$field][$value] ?? "#{$value}") : ($field === 'status' ? ucfirst($value) : $value));

        return $activities->map(function ($activity) use ($labels, $display) {
            $changes = [];

            if ($activity->event === 'updated') {
                $old = $activity->attribute_changes?->get('old') ?? [];

                foreach ($activity->attribute_changes?->get('attributes') ?? [] as $field => $new) {
                    $changes[] = [
                        'field' => $labels[$field] ?? $field,
                        'old'   => $display($field, $old[$field] ?? null),
                        'new'   => $display($field, $new),
                    ];
                }
            }

            return [
                'id'         => $activity->id,
                'event'      => $activity->event,
                'causer'     => $activity->causer?->name,
                'changes'    => $changes,
                'added'      => $activity->getProperty('added', []),
                'removed'    => $activity->getProperty('removed', []),
                'routing'    => $activity->event === 'routed'
                    ? $activity->properties->only(['team', 'assignee', 'reason'])
                    : null,
                'automation' => $activity->getProperty('automation'),
                'escalation' => $activity->event === 'escalated'
                    ? $activity->properties->only(['reason', 'recipients'])
                    : null,
                'created_at' => $activity->created_at,
            ];
        });
    }

    private function priorities()
    {
        return Priority::orderBy('position')->get([
            'id',
            'name',
            'slug',
            'color',
            'description',
            'time_to_resolve',
            'position',
        ]);
    }

    private function prioritySlugs(): array
    {
        $slugs = $this->priorities()->pluck('slug')->all();

        return ! empty($slugs) ? $slugs : ['low', 'medium', 'high', 'urgent'];
    }

    private function linkToCustomer(Ticket $ticket, ?string $email, ?string $name = null): void
    {
        if (! $email) {
            return;
        }

        if ($ticket->customer_id) {
            return;
        }

        $customer = $ticket->resolveCustomer($email);

        if ($customer) {
            $ticket->update(['customer_id' => $customer->id]);
            $this->addCustomerContact($customer, $email, $name);
            $this->notifyCustomerTeams($ticket, $customer);
        }
    }

    private function addCustomerContact(Customer $customer, string $email, ?string $name): void
    {
        $exists = CustomerContact::whereRaw('LOWER(email) = ?', [strtolower($email)])->exists();

        if (! $exists) {
            $customer->contacts()->create([
                'name'  => $name ?: $email,
                'email' => $email,
            ]);
        }
    }

    /**
     * Route a new ticket to its team/agent and send the creation notifications:
     * admins always hear about it; the assignee gets an assignment notice, or the
     * whole team is told when the ticket is left in its queue.
     */
    private function routeNewTicket(Ticket $ticket): void
    {
        $admins = $this->notifyAdminsOfNewTicket($ticket);
        $assignee = $this->router->route($ticket);

        if ($assignee) {
            $assignee->notify(new TicketAssigned($ticket));

            return;
        }

        $this->notifyResponsibleTeam($ticket, $admins);
    }

    private function notifyAdminsOfNewTicket(Ticket $ticket): Collection
    {
        $admins = User::whereHas('roles', fn($q) => $q->where('name', 'admin')->where('guard_name', 'web'))->get();

        if ($admins->isNotEmpty()) {
            Notification::send($admins, new TicketCreated($ticket));
        }

        return $admins;
    }

    private function notifyResponsibleTeam(Ticket $ticket, Collection $alreadyNotified): void
    {
        $team = $ticket->team;

        if (! $team) {
            return;
        }

        $users = $team->users()->get()->reject(
            fn(User $user) => $alreadyNotified->contains('id', $user->id)
        );

        if ($users->isNotEmpty()) {
            Notification::send($users, new TicketCreated($ticket));
        }
    }

    private function notifyCustomerTeams(Ticket $ticket, Customer $customer): void
    {
        $users = $customer->teams()->with('users')->get()
            ->flatMap(fn($team) => $team->users)
            ->unique('id');

        if ($users->isNotEmpty()) {
            Notification::send($users, new TicketLinkedToCustomer($ticket, $customer));
        }
    }

    private function storeAttachments(Request $request, Ticket $ticket, ?int $uploadedBy = null): void
    {
        foreach ($request->file('attachments', []) as $file) {
            $path = $file->store('ticket-attachments/' . $ticket->id);

            $ticket->attachments()->create([
                'original_name' => $file->getClientOriginalName(),
                'path' => $path,
                'mime_type' => $file->getClientMimeType(),
                'size' => $file->getSize(),
                'uploaded_by' => $uploadedBy,
            ]);
        }
    }
}
