<?php

namespace App\Services\ConsulteazeImport;

use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * Works out who raised each source ticket. People on a known customer's email domain get a
 * customer login and contact on that company. Staff who raised tickets keep their staff
 * account and are linked to their company only through the ticket. Anyone else stays a guest
 * requester: name and email on the ticket, no customer and no login.
 */
class CustomerImporter implements ImportStep
{
    /** Email domain => customer company. */
    private const COMPANY_NAMES = [
        '360solution.co.za' => '360 Solutions',
        'blackboardbi.com' => 'Blackboard BI',
        'cibc.co.za' => 'NBC',
        'nbc.org.za' => 'NBC',
        'qyt.co.za' => 'QYT',
        'reiviloindustrial.co.za' => 'Reivilo Industrial',
        'sasol.com' => 'Sasol',
        'treescape.co.za' => 'Treescape',
    ];

    /** @var array<string, Customer> company name => customer */
    private array $companies = [];

    public function run(ImportContext $context): int
    {
        Role::findOrCreate('customer', 'web');

        $people = $this->people($context);
        $staff = User::whereIn('email', $people->keys())->whereIn('role', ['admin', 'agent'])->pluck('id', 'email');
        $defaults = $this->defaultContacts($people->except($staff->keys()->all()));
        $contacts = 0;

        foreach ($people as $email => $person) {
            $customer = $this->customerFor($email, $person);
            $requester = ['user_id' => $staff[$email] ?? null, 'customer_id' => $customer?->id, 'name' => $person->name, 'email' => $email];

            if ($customer && ! $requester['user_id']) {
                $requester['user_id'] = $this->createContact($customer, $email, $person, $defaults->contains($email), $context)->id;
                $contacts++;
            }

            $context->requesters[$email] = $requester;
        }

        return $contacts;
    }

    /**
     * One row per distinct requester email, named as on their latest ticket.
     *
     * @return Collection<string, object{name: string, tickets: int, first_at: string}>
     */
    private function people(ImportContext $context): Collection
    {
        return $context->source->table('tickets')
            ->orderBy('created_at')
            ->get(['name', 'email', 'created_at'])
            ->groupBy(fn ($ticket) => Str::lower(trim($ticket->email)))
            ->map(fn (Collection $tickets) => (object) [
                'name' => trim($tickets->last()->name) ?: Str::before($tickets->last()->email, '@'),
                'tickets' => $tickets->count(),
                'first_at' => $tickets->first()->created_at ?? $context->now,
            ]);
    }

    /**
     * The contact who raised the most tickets is the default contact for their customer.
     *
     * @return Collection<int, string>
     */
    private function defaultContacts(Collection $people): Collection
    {
        return $people
            ->filter(fn ($person, string $email) => $this->companyName($email) !== null)
            ->groupBy(fn ($person, string $email) => $this->companyName($email), preserveKeys: true)
            ->map(fn (Collection $group) => $group->sortByDesc('tickets')->keys()->first())
            ->values();
    }

    private function customerFor(string $email, object $person): ?Customer
    {
        $name = $this->companyName($email);

        return $name === null ? null : $this->companies[$name] ??= $this->createCustomer($name, $person->first_at);
    }

    private function companyName(string $email): ?string
    {
        return self::COMPANY_NAMES[Str::after($email, '@')] ?? null;
    }

    private function createCustomer(string $name, string $createdAt): Customer
    {
        $customer = new Customer;
        $customer->timestamps = false;
        $customer->forceFill([
            'type' => 'company',
            'name' => $name,
            'is_active' => true,
            // Off until someone chooses to send these customers reports.
            'monthly_report_enabled' => false,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ])->save();

        return $customer;
    }

    /**
     * A portal login with an unusable random password (the customer sets their own via
     * password reset), linked to the company as a contact.
     */
    private function createContact(Customer $customer, string $email, object $person, bool $isDefault, ImportContext $context): User
    {
        $user = new User;
        $user->timestamps = false;
        $user->forceFill([
            'name' => $person->name,
            'email' => $email,
            'password' => Hash::make(Str::random(40)),
            'role' => 'customer',
            'email_verified_at' => $context->now,
            'created_at' => $person->first_at,
            'updated_at' => $person->first_at,
        ])->save();

        $user->syncRoles(['customer']);

        $contact = new CustomerContact;
        $contact->timestamps = false;
        $contact->forceFill([
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'name' => $person->name,
            'email' => $email,
            'is_default' => $isDefault,
            'can_view_all_tickets' => false,
            'created_at' => $person->first_at,
            'updated_at' => $person->first_at,
        ])->save();

        return $user;
    }
}
