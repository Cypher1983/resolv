<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(): Response
    {
        $customers = Customer::with('contacts')->orderBy('name')->get();

        return Inertia::render('Admin/Customers/Index', [
            'customers' => $customers,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);
        $contacts = $this->validatedContacts($request, $validated['type']);

        DB::transaction(function () use ($validated, $contacts) {
            $customer = Customer::create($validated);
            $this->syncContacts($customer, $contacts);
        });

        return back()->with('success', 'Customer created.');
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $validated = $this->validated($request);
        $contacts = $this->validatedContacts($request, $validated['type']);

        DB::transaction(function () use ($customer, $validated, $contacts) {
            $customer->update($validated);
            $this->syncContacts($customer, $contacts);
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
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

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
        $customer->contacts()->delete();

        foreach ($contacts as $contact) {
            $customer->contacts()->create($contact);
        }
    }
}
