<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Priority;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

/**
 * Fictional, realistic-looking data for the help-page screenshots.
 *
 * Every person, company and address here is made up (emails use the reserved .example domain).
 * Run it only against a throwaway database: scripts/help-screenshots.mjs does that for you.
 */
class HelpDemoSeeder extends Seeder
{
    public const PASSWORD = 'password';

    public function run(): void
    {
        Role::findOrCreate('customer', 'web');
        $this->call(PermissionSeeder::class);

        $this->seedPriorities();

        $password = Hash::make(self::PASSWORD);

        $this->user('Alex Morgan', 'admin@resolv.example', 'admin', $password);

        $serviceDesk = Team::create(['name' => 'Service Desk', 'color' => '#2563EB', 'description' => 'First line for all support requests']);
        $apps = Team::create(['name' => 'Applications', 'color' => '#10B981', 'description' => 'Looks after the business systems we support']);

        $sarah = $this->user('Sarah Chen', 'sarah@resolv.example', 'agent', $password);
        $marcus = $this->user('Marcus Webb', 'marcus@resolv.example', 'agent', $password);
        $priya = $this->user('Priya Naidoo', 'priya@resolv.example', 'agent', $password);

        $sarah->teams()->attach([$serviceDesk->id => ['is_lead' => true], $apps->id => ['is_lead' => false]]);
        $marcus->teams()->attach($serviceDesk->id);
        $priya->teams()->attach($apps->id);

        $categories = collect([
            ['name' => 'Technical Support', 'color' => '#3B82F6', 'description' => 'Errors, outages and things that are not working', 'team_id' => $serviceDesk->id],
            ['name' => 'Account', 'color' => '#8B5CF6', 'description' => 'Logins, passwords and user access', 'team_id' => $serviceDesk->id],
            ['name' => 'Feature Request', 'color' => '#F59E0B', 'description' => 'Ideas and changes to the systems', 'team_id' => $apps->id],
            ['name' => 'General Enquiry', 'color' => '#6B7280', 'description' => 'Anything else', 'team_id' => null],
        ])->mapWithKeys(fn (array $data) => [$data['name'] => Category::create($data)]);

        $applications = collect([
            ['name' => 'Payroll Portal', 'slug' => 'payroll-portal', 'color' => '#0EA5E9', 'description' => 'Monthly payroll and payslips'],
            ['name' => 'Fleet Tracker', 'slug' => 'fleet-tracker', 'color' => '#F97316', 'description' => 'Vehicle tracking and trip logs'],
            ['name' => 'Client Website', 'slug' => 'client-website', 'color' => '#22C55E', 'description' => 'Public website and contact forms'],
        ])->mapWithKeys(fn (array $data) => [$data['name'] => Application::create($data + ['team_id' => $apps->id, 'is_active' => true])]);

        $kestrel = $this->customer('Kestrel Logistics', 'support@kestrel.example', [$applications['Fleet Tracker'], $applications['Payroll Portal']]);
        $brightwater = $this->customer('Brightwater Foods', 'it@brightwater.example', [$applications['Payroll Portal'], $applications['Client Website']]);
        $fernhill = $this->customer('Fernhill Clinics', 'admin@fernhill.example', [$applications['Client Website']]);

        $thandi = $this->contact($kestrel, 'Thandi Mokoena', 'thandi@kestrel.example', 'Operations Manager', $password, true);
        $david = $this->contact($kestrel, 'David Botha', 'david@kestrel.example', 'Dispatcher', $password);
        $lerato = $this->contact($brightwater, 'Lerato Dlamini', 'lerato@brightwater.example', 'HR Officer', $password, true);
        $james = $this->contact($fernhill, 'James Okafor', 'james@fernhill.example', 'Practice Manager', $password, true);

        $tickets = [
            [$thandi, $kestrel, 'Fleet Tracker', 'Technical Support', 'Trucks not showing on the live map since this morning', 'Since about 07:30 none of our trucks appear on the live map. The trip log still updates, so the devices seem to be online. This is stopping dispatch from planning routes.', 'urgent', 'open', $priya, 0],
            [$david, $kestrel, 'Fleet Tracker', 'Feature Request', 'Export trip history to Excel', 'Could we get an option to export a vehicle\'s trip history for a date range to Excel? We currently copy it out by hand for our monthly fuel claims.', 'low', 'open', null, 1],
            [$thandi, $kestrel, 'Payroll Portal', 'Account', 'New staff member cannot log in to the payroll portal', 'Our new driver, started 1 December, gets "account not found" when logging in. Can you check that the account was created?', 'medium', 'pending', $marcus, 2],
            [$lerato, $brightwater, 'Payroll Portal', 'Technical Support', 'Payslips for November show the wrong tax year', 'All November payslips print "Tax year 2025" in the header. The amounts look right. We need corrected payslips before the 25th.', 'high', 'open', $priya, 1],
            [$lerato, $brightwater, 'Client Website', 'Technical Support', 'Contact form on the website returns an error', 'When customers submit the contact form they see "Something went wrong". We noticed it after the weekend.', 'high', 'resolved', $sarah, 5],
            [$lerato, $brightwater, 'Payroll Portal', 'General Enquiry', 'How do we add a new cost centre?', 'We are opening a new branch in January. What is the process to add a cost centre in payroll?', 'low', 'closed', $marcus, 12],
            [$james, $fernhill, 'Client Website', 'Feature Request', 'Add online booking link to the home page', 'Please add a prominent "Book an appointment" button on the home page that links to our booking system.', 'medium', 'open', $sarah, 3],
            [$james, $fernhill, 'Client Website', 'Account', 'Reset password for website editor account', 'Our receptionist is locked out of the website editor after too many attempts.', 'medium', 'resolved', $marcus, 8],
            [$david, $kestrel, 'Fleet Tracker', 'Technical Support', 'Speeding alerts sent for parked vehicles', 'We received three speeding alerts overnight for vehicles that were parked at the depot.', 'medium', 'open', null, 0],
            [$thandi, $kestrel, 'Payroll Portal', 'Technical Support', 'Overtime not calculated on public holidays', 'Overtime worked on 16 December was paid at the normal rate instead of double time.', 'high', 'resolved', $priya, 15],
            [$lerato, $brightwater, 'Client Website', 'General Enquiry', 'Renewal date for the website hosting', 'When is our hosting due for renewal, and will the price change?', 'low', 'closed', $sarah, 20],
            [$james, $fernhill, 'Client Website', 'Technical Support', 'Website slow to load on mobile phones', 'Patients tell us the site takes a long time to open on their phones, especially the services page.', 'medium', 'pending', $sarah, 4],
        ];

        foreach ($tickets as $i => [$requester, $customer, $app, $category, $subject, $description, $priority, $status, $agent, $daysAgo]) {
            $createdAt = Carbon::now()->subDays($daysAgo)->setTime(8 + ($i % 8), 15 + $i);

            Carbon::setTestNow($createdAt);

            $ticket = Ticket::create([
                'subject' => $subject,
                'description' => $description,
                'status' => 'open',
                'priority' => $priority,
                'category_id' => $categories[$category]->id,
                'application_id' => $applications[$app]->id,
                'team_id' => $categories[$category]->team_id ?? $serviceDesk->id,
                'user_id' => $requester->id,
                'customer_id' => $customer->id,
                'assigned_to' => $agent?->id,
            ]);

            if ($agent) {
                Carbon::setTestNow($createdAt->copy()->addMinutes(40));
                $this->reply($ticket, $agent, "Hi {$requester->name}, thanks for letting us know. I'm looking into this now and will update you shortly.");
                $ticket->update(['first_replied_at' => now()]);
            }

            if ($agent && $i % 3 === 0) {
                Carbon::setTestNow($createdAt->copy()->addHours(2));
                $this->reply($ticket, $agent, 'Checked the logs: the problem started after last night\'s update. Raising it with the vendor.', internal: true);
            }

            if ($status === 'pending') {
                Carbon::setTestNow($createdAt->copy()->addHours(3));
                $this->reply($ticket, $agent, 'Could you send us a screenshot of what you see, and the time it happened?');
            }

            if (in_array($status, ['pending', 'resolved', 'closed'], true)) {
                Carbon::setTestNow($createdAt->copy()->addHours(3));
                $ticket->update(['status' => $status === 'pending' ? 'pending' : 'resolved']);
            }

            if (in_array($status, ['resolved', 'closed'], true)) {
                Carbon::setTestNow($createdAt->copy()->addHours(4));
                $this->reply($ticket, $requester, 'That has fixed it, thank you!');
                $ticket->update(['csat_rating' => 4 + ($i % 2), 'csat_comment' => 'Quick and friendly help.', 'csat_submitted_at' => now()]);
            }

            if ($status === 'closed') {
                Carbon::setTestNow($createdAt->copy()->addDays(2));
                $ticket->update(['status' => 'closed', 'closed_at' => now()]);
            }
        }

        Carbon::setTestNow();

        // A guest ticket: logged from the public page without an account.
        Ticket::create([
            'subject' => 'Question about your support hours over the holidays',
            'description' => 'Will your support desk be open between Christmas and New Year?',
            'status' => 'open',
            'priority' => 'low',
            'category_id' => $categories['General Enquiry']->id,
            'team_id' => $serviceDesk->id,
            'guest_name' => 'Nomsa Khumalo',
            'guest_email' => 'nomsa@mail.example',
        ]);
    }

    private function seedPriorities(): void
    {
        $now = now();

        Priority::upsert([
            ['name' => 'Low', 'slug' => 'low', 'color' => '#64748B', 'description' => 'Low impact issues and routine requests.', 'time_to_resolve' => 72, 'position' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Medium', 'slug' => 'medium', 'color' => '#3B82F6', 'description' => 'Standard support requests needing timely attention.', 'time_to_resolve' => 24, 'position' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'High', 'slug' => 'high', 'color' => '#F59E0B', 'description' => 'Business-impacting issues that should be prioritised.', 'time_to_resolve' => 8, 'position' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Urgent', 'slug' => 'urgent', 'color' => '#EF4444', 'description' => 'Critical incidents requiring immediate response.', 'time_to_resolve' => 4, 'position' => 4, 'created_at' => $now, 'updated_at' => $now],
        ], ['slug'], ['name', 'color', 'description', 'time_to_resolve', 'position', 'updated_at']);
    }

    private function user(string $name, string $email, string $role, string $password): User
    {
        $user = User::factory()->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => $role,
        ]);
        $user->syncRoles([$role]);

        return $user;
    }

    private function customer(string $name, string $email, array $applications): Customer
    {
        $customer = Customer::create([
            'type' => 'company',
            'name' => $name,
            'email' => $email,
            'is_active' => true,
        ]);
        $customer->applications()->attach(collect($applications)->pluck('id'));

        return $customer;
    }

    private function contact(Customer $customer, string $name, string $email, string $role, string $password, bool $isDefault = false): User
    {
        $user = $this->user($name, $email, 'customer', $password);

        CustomerContact::create([
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'is_default' => $isDefault,
            'can_view_all_tickets' => $isDefault,
        ]);

        return $user;
    }

    private function reply(Ticket $ticket, User $sender, string $body, bool $internal = false): void
    {
        TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $sender->id,
            'body' => $body,
            'is_internal' => $internal,
        ]);
    }
}
