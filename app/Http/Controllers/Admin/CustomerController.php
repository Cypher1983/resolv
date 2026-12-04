<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Priority;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(): Response
    {
        $customers = Customer::with([
            'contacts',
            'prioritySlas',
            'applications:id,name',
            // Recent monthly report attempts for the history popover.
            'monthlyReports' => fn ($q) => $q->with('sender:id,name')->latest()->limit(6),
        ])->orderBy('name')->get();

        return Inertia::render('Admin/Customers/Index', [
            'customers' => $customers,
            'priorities' => Priority::orderBy('position')->get(['id', 'name', 'slug', 'time_to_resolve']),
            'applications' => Application::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);
        $contacts = $this->validatedContacts($request, $validated['type']);
        $slaOverrides = $this->validatedSlaOverrides($request);
        $applicationIds = $this->validatedApplicationIds($request);
        $ticketId = $request->user()->can('tickets.link-customer')
            ? $request->validate(['ticket_id' => ['nullable', 'exists:tickets,id']])['ticket_id'] ?? null
            : null;

        DB::transaction(function () use ($validated, $contacts, $slaOverrides, $applicationIds, $ticketId) {
            $customer = Customer::create($validated);
            $this->syncContacts($customer, $contacts);
            $this->syncSlaOverrides($customer, $slaOverrides);
            $customer->applications()->sync($applicationIds);

            if ($ticketId) {
                $ticket = Ticket::find($ticketId);
                $this->addRequesterAsContact($customer, $ticket);
                $ticket?->update(['customer_id' => $customer->id]);
            }
        });

        return back()->with('success', 'Customer created.');
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $validated = $this->validated($request);
        $contacts = $this->validatedContacts($request, $validated['type']);
        $slaOverrides = $this->validatedSlaOverrides($request);
        $applicationIds = $this->validatedApplicationIds($request);

        DB::transaction(function () use ($customer, $validated, $contacts, $slaOverrides, $applicationIds) {
            $customer->update($validated);
            $this->syncContacts($customer, $contacts);
            $this->syncSlaOverrides($customer, $slaOverrides);
            $customer->applications()->sync($applicationIds);
        });

        return back()->with('success', 'Customer updated.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $customer->delete();

        return back()->with('success', 'Customer deleted.');
    }

    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'type' => ['required', 'in:company,individual'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'registration_number' => ['nullable', 'string', 'max:255'],
            'vat_number' => ['nullable', 'string', 'max:255'],
            'id_number' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'monthly_report_enabled' => ['nullable', 'boolean'],
            'monthly_report_day' => ['nullable', 'integer', 'between:1,28'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['monthly_report_enabled'] = $request->boolean('monthly_report_enabled', true);
        $validated['monthly_report_day'] = $validated['monthly_report_day'] ?? 1;

        if ($validated['type'] === 'individual') {
            $validated['contact_person'] = null;
            $validated['registration_number'] = null;
            $validated['vat_number'] = null;
        } else {
            $validated['id_number'] = null;
        }

        return $validated;
    }

    private function validatedContacts(Request $request, string $type): array
    {
        if ($type !== 'company') {
            return [];
        }

        $validated = $request->validate([
            'contacts' => ['array'],
            'contacts.*.name' => ['required', 'string', 'max:255'],
            'contacts.*.email' => ['nullable', 'email', 'max:255'],
            'contacts.*.phone' => ['nullable', 'string', 'max:50'],
            'contacts.*.role' => ['nullable', 'string', 'max:255'],
            'contacts.*.is_default' => ['nullable', 'boolean'],
            'contacts.*.can_view_all_tickets' => ['nullable', 'boolean'],
        ]);

        $contacts = $validated['contacts'] ?? [];

        $defaultIndex = collect($contacts)->search(fn ($contact) => $contact['is_default'] ?? false);

        foreach ($contacts as $index => &$contact) {
            $contact['is_default'] = $defaultIndex === false
                ? $index === 0
                : $index === $defaultIndex;
        }

        return $contacts;
    }

    private function syncContacts(Customer $customer, array $contacts): void
    {
        // Contacts are recreated on every save, so carry each one's account link over by email
        $userIds = $customer->contacts()
            ->whereNotNull('user_id')
            ->pluck('user_id', 'email')
            ->mapWithKeys(fn ($userId, $email) => [strtolower($email) => $userId]);

        // Free the unique user_id before soft-deleting, so the link can move to the new row
        $customer->contacts()->update(['user_id' => null]);
        $customer->contacts()->delete();

        foreach ($contacts as $contact) {
            $email = strtolower($contact['email'] ?? '');

            $customer->contacts()->create($contact + ['user_id' => $userIds[$email] ?? null]);
        }
    }

    private function addRequesterAsContact(Customer $customer, ?Ticket $ticket): void
    {
        if (! $ticket || ! $ticket->requester_email) {
            return;
        }

        if ($ticket->user && $ticket->user->isStaff()) {
            return;
        }

        $contacts = CustomerContact::whereRaw('LOWER(email) = ?', [strtolower($ticket->requester_email)])->get();

        $newContact = $contacts->firstWhere('customer_id', $customer->id);
        $oldContact = $contacts->first(fn (CustomerContact $c) => $c->customer_id !== $customer->id);

        if ($oldContact) {
            // Requester is already linked elsewhere: move that contact (and, via the
            // CustomerContact model's updated hook, all of their tickets) here instead
            // of leaving a stale duplicate behind.
            $newContact?->delete();
            $oldContact->update(['customer_id' => $customer->id]);

            return;
        }

        if (! $newContact) {
            $customer->contacts()->create([
                'name' => $ticket->requester_name,
                'email' => $ticket->requester_email,
                'user_id' => $ticket->user_id,
            ]);
        }
    }

    private function validatedSlaOverrides(Request $request): array
    {
        $validated = $request->validate([
            'priority_slas' => ['array'],
            'priority_slas.*.priority_id' => ['required', 'exists:priorities,id'],
            'priority_slas.*.time_to_resolve' => ['nullable', 'integer', 'min:1', 'max:8760'],
        ]);

        return $validated['priority_slas'] ?? [];
    }

    private function syncSlaOverrides(Customer $customer, array $overrides): void
    {
        $customer->prioritySlas()->delete();

        foreach ($overrides as $override) {
            if (! isset($override['time_to_resolve'])) {
                continue;
            }

            $customer->prioritySlas()->create([
                'priority_id' => $override['priority_id'],
                'time_to_resolve' => $override['time_to_resolve'],
            ]);
        }
    }

    private function validatedApplicationIds(Request $request): array
    {
        $validated = $request->validate([
            'application_ids' => ['array'],
            'application_ids.*' => ['exists:applications,id'],
        ]);

        return $validated['application_ids'] ?? [];
    }
}
