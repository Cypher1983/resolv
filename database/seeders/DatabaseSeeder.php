<?php

namespace Database\Seeders;

use App\Models\Automation;
use App\Models\Category;
use App\Models\Priority;
use App\Models\Tag;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        foreach (['admin', 'agent', 'customer'] as $roleName) {
            Role::findOrCreate($roleName, 'web');
        }

        $now = now();

        Priority::upsert([
            ['name' => 'Low', 'slug' => 'low', 'color' => '#64748B', 'description' => 'Low impact issues and routine requests.', 'time_to_resolve' => 72, 'position' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Medium', 'slug' => 'medium', 'color' => '#3B82F6', 'description' => 'Standard support requests needing timely attention.', 'time_to_resolve' => 24, 'position' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'High', 'slug' => 'high', 'color' => '#F59E0B', 'description' => 'Business-impacting issues that should be prioritised.', 'time_to_resolve' => 8, 'position' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Urgent', 'slug' => 'urgent', 'color' => '#EF4444', 'description' => 'Critical incidents requiring immediate response.', 'time_to_resolve' => 4, 'position' => 4, 'created_at' => $now, 'updated_at' => $now],
        ], ['slug'], ['name', 'color', 'description', 'time_to_resolve', 'position', 'updated_at']);

        // Admin
        $admin = User::factory()->create([
            'name'     => 'Admin User',
            'email'    => 'admin@resolv.app',
            'password' => Hash::make('password'),
            'role'     => 'admin',
        ]);
        $admin->syncRoles(['admin']);

        $teams = collect([
            ['name' => 'Support', 'color' => '#2563EB', 'description' => 'Handles general support requests'],
            ['name' => 'Billing', 'color' => '#10B981', 'description' => 'Handles billing and subscription issues'],
        ])->map(fn($data) => Team::create($data));

        // Agents
        $agents = collect([
            ['name' => 'Sarah Chen', 'email' => 'sarah@resolv.app'],
            ['name' => 'Marcus Webb', 'email' => 'marcus@resolv.app'],
        ])->map(fn($data) => User::factory()->create([
            ...$data,
            'password' => Hash::make('password'),
            'role' => 'agent',
            'team_id' => $teams->random()->id,
        ]))->each(fn(User $agent) => $agent->syncRoles(['agent']));

        // Customers
        $customers = User::factory(8)->create(['role' => 'customer']);
        $customers->each(fn(User $customer) => $customer->syncRoles(['customer']));

        // Categories
        $categories = collect([
            ['name' => 'Technical Support', 'color' => '#3B82F6', 'description' => 'Software bugs and technical issues'],
            ['name' => 'Billing',            'color' => '#10B981', 'description' => 'Invoices, payments, and subscriptions'],
            ['name' => 'Account',            'color' => '#8B5CF6', 'description' => 'Account access and settings'],
            ['name' => 'Feature Request',    'color' => '#F59E0B', 'description' => 'New feature suggestions'],
            ['name' => 'General Enquiry',    'color' => '#6B7280', 'description' => 'General questions'],
        ])->map(fn($data) => Category::create($data));

        // Tags
        $tags = collect([
            ['name' => 'urgent',     'color' => '#EF4444'],
            ['name' => 'bug',        'color' => '#F97316'],
            ['name' => 'follow-up',  'color' => '#3B82F6'],
            ['name' => 'escalated',  'color' => '#8B5CF6'],
        ])->map(fn($data) => Tag::create($data));

        // Tickets
        $statuses   = ['open', 'open', 'open', 'pending', 'resolved', 'closed'];
        $priorities = ['low', 'medium', 'medium', 'high', 'urgent'];

        for ($i = 0; $i < 40; $i++) {
            $customer = $customers->random();
            $agent    = $agents->random();
            $status   = $statuses[array_rand($statuses)];

            $ticket = Ticket::create([
                'subject'     => fake()->sentence(6, true),
                'description' => fake()->paragraphs(2, true),
                'status'      => $status,
                'priority'    => $priorities[array_rand($priorities)],
                'category_id' => $categories->random()->id,
                'user_id'     => $customer->id,
                'assigned_to' => fake()->boolean(70) ? $agent->id : null,
                'resolved_at' => in_array($status, ['resolved', 'closed']) ? now()->subHours(rand(1, 48)) : null,
                'created_at'  => now()->subDays(rand(0, 30)),
            ]);

            // Add 1-3 replies to some tickets
            if (fake()->boolean(60)) {
                $repliesCount = rand(1, 3);
                $lastSender   = $agent;
                for ($r = 0; $r < $repliesCount; $r++) {
                    $sender     = $r % 2 === 0 ? $agent : $customer;
                    $isInternal = $sender->isStaff() && fake()->boolean(20);

                    TicketReply::create([
                        'ticket_id'   => $ticket->id,
                        'user_id'     => $sender->id,
                        'body'        => fake()->paragraph(),
                        'is_internal' => $isInternal,
                        'created_at'  => $ticket->created_at->addHours($r + 1),
                    ]);
                    $lastSender = $sender;
                }

                $ticket->update(['first_replied_at' => $ticket->created_at->addHours(1)]);
            }
        }

        // Sample automations
        Automation::create([
            'name'        => 'Auto-assign urgent tickets',
            'description' => 'Assign all new urgent tickets to senior agents',
            'trigger'     => 'ticket_created',
            'conditions'  => [['field' => 'priority', 'operator' => 'equals', 'value' => 'urgent']],
            'actions'     => [['type' => 'assign_agent', 'value' => $agents->first()->id]],
            'is_active'   => true,
        ]);

        Automation::create([
            'name'        => 'Escalate unassigned tickets',
            'description' => 'Notify admin when tickets go unassigned for 2 hours',
            'trigger'     => 'ticket_unassigned',
            'conditions'  => [['field' => 'age_hours', 'operator' => 'greater_than', 'value' => '2']],
            'actions'     => [['type' => 'notify_admin', 'value' => null]],
            'is_active'   => true,
        ]);

        Automation::create([
            'name'        => 'Auto-close resolved tickets',
            'description' => 'Close tickets that have been resolved for 7 days with no activity',
            'trigger'     => 'status_changed',
            'conditions'  => [
                ['field' => 'status', 'operator' => 'equals', 'value' => 'resolved'],
                ['field' => 'days_since_resolved', 'operator' => 'greater_than', 'value' => '7'],
            ],
            'actions'     => [['type' => 'set_status', 'value' => 'closed']],
            'is_active'   => false,
        ]);
    }
}
