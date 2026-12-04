<?php

namespace Tests\Feature\Api;

use App\Models\ApiKey;
use App\Models\Application;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketReply;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class IntegrationApiTest extends TestCase
{
    use RefreshDatabase;

    private Application $web;

    private Application $portal;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $this->web = Application::create(['name' => 'Company Website', 'slug' => 'company-website', 'color' => '#2563EB', 'is_active' => true]);
        $this->portal = Application::create(['name' => 'Customer Portal', 'slug' => 'customer-portal', 'color' => '#16A34A', 'is_active' => true]);
    }

    /**
     * @param  list<string>  $scopes
     */
    private function integrationKey(array $scopes): string
    {
        [, $plain] = ApiKey::issueIntegration('WatchTowerX', $scopes);

        return $plain;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function ticket(array $attributes = []): Ticket
    {
        $sla = array_intersect_key($attributes, array_flip(['sla_due_at', 'sla_breached_at', 'sla_paused_at']));

        $ticket = Ticket::create([
            'subject' => 'Checkout is broken',
            'description' => 'The pay button does nothing.',
            'application_id' => $this->web->id,
            'priority' => 'medium',
            'status' => 'open',
            'guest_name' => 'Jane Guest',
            'guest_email' => 'jane@example.com',
            ...array_diff_key($attributes, $sla),
        ]);

        // Set the SLA fields last, past the observer that computes them.
        $ticket->forceFill(['sla_due_at' => null, 'sla_breached_at' => null, 'sla_paused_at' => null, ...$sla])->saveQuietly();

        return $ticket;
    }

    /**
     * @return list<string>
     */
    private function subjects(string $uri, string $key): array
    {
        $response = $this->withToken($key)->getJson($uri)->assertOk();

        $subjects = array_column($response->json('data'), 'subject');
        sort($subjects);

        return $subjects;
    }

    public function test_the_integration_endpoints_need_a_key(): void
    {
        $ticket = $this->ticket();

        $this->getJson('/api/v1/tickets')->assertUnauthorized();
        $this->getJson('/api/v1/tickets/'.$ticket->reference_id)->assertUnauthorized();
        $this->getJson('/api/v1/applications/summary')->assertUnauthorized();
    }

    public function test_application_keys_cannot_use_the_integration_endpoints(): void
    {
        $ticket = $this->ticket();
        [, $key] = ApiKey::issue($this->web, 'Contact form');

        $this->withToken($key)->getJson('/api/v1/tickets')->assertForbidden();
        $this->withToken($key)->getJson('/api/v1/tickets/'.$ticket->reference_id)->assertForbidden();
        $this->withToken($key)->getJson('/api/v1/applications/summary')->assertForbidden();
    }

    public function test_integration_keys_need_the_matching_scope(): void
    {
        $ticket = $this->ticket();
        $summaryOnly = $this->integrationKey(['summary:read']);
        $readOnly = $this->integrationKey(['tickets:read']);

        $this->withToken($summaryOnly)->getJson('/api/v1/tickets')
            ->assertForbidden()
            ->assertJsonPath('message', 'This key does not have the tickets:read scope.');
        $this->withToken($summaryOnly)->getJson('/api/v1/tickets/'.$ticket->reference_id)->assertForbidden();
        $this->withToken($readOnly)->getJson('/api/v1/applications/summary')->assertForbidden();
    }

    public function test_a_call_refused_for_a_missing_scope_does_not_mark_the_key_used(): void
    {
        [$apiKey, $plain] = ApiKey::issueIntegration('WatchTowerX', ['summary:read']);

        $this->withToken($plain)->getJson('/api/v1/tickets')->assertForbidden();
        $this->withToken($plain)->postJson('/api/v1/tickets', [])->assertForbidden();

        $this->assertNull($apiKey->fresh()->last_used_at);

        $this->withToken($plain)->getJson('/api/v1/applications/summary')->assertOk();

        $this->assertNotNull($apiKey->fresh()->last_used_at);
    }

    public function test_integration_keys_need_tickets_write_to_open_tickets(): void
    {
        $key = $this->integrationKey(['tickets:read']);

        $this->withToken($key)->postJson('/api/v1/tickets', [
            'name' => 'WatchTowerX',
            'email' => 'alerts@example.com',
            'subject' => 'Down',
            'description' => 'Site is down',
            'application' => 'company-website',
        ])->assertForbidden()->assertJsonPath('message', 'This key does not have the tickets:write scope.');

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_the_ticket_list_items_have_the_contract_fields_and_no_contact_details(): void
    {
        $customer = Customer::create(['name' => 'Acme Ltd']);
        $team = Team::create(['name' => 'Web team', 'color' => '#2563EB']);
        $agent = User::factory()->create(['name' => 'Alex Agent']);
        $ticket = $this->ticket(['sla_due_at' => now()->addHours(3)]);
        $ticket->forceFill([
            'customer_id' => $customer->id,
            'team_id' => $team->id,
            'assigned_to' => $agent->id,
            'source' => 'watchtowerx',
            'external_ref' => 'outage-1',
            'first_replied_at' => now(),
        ])->saveQuietly();

        $response = $this->withToken($this->integrationKey(['tickets:read']))
            ->getJson('/api/v1/tickets')
            ->assertOk()
            ->assertJsonPath('data.0.reference_id', $ticket->reference_id)
            ->assertJsonPath('data.0.application', ['slug' => 'company-website', 'name' => 'Company Website'])
            ->assertJsonPath('data.0.customer', ['id' => $customer->id, 'name' => 'Acme Ltd'])
            ->assertJsonPath('data.0.assignee', ['name' => 'Alex Agent'])
            ->assertJsonPath('data.0.team', ['name' => 'Web team'])
            ->assertJsonPath('data.0.source', 'watchtowerx')
            ->assertJsonPath('data.0.sla_due_at', $ticket->fresh()->sla_due_at->toIso8601String())
            ->assertJsonPath('data.0.sla_breached_at', null)
            ->assertJsonPath('data.0.url', route('tickets.show', $ticket))
            ->assertJsonPath('meta', ['page' => 1, 'per_page' => 50, 'total' => 1, 'last_page' => 1])
            ->assertJsonMissingPath('data.0.description');

        $this->assertNotNull($response->json('data.0.first_replied_at'));
        $this->assertStringNotContainsString('jane@example.com', $response->getContent());
    }

    public function test_the_ticket_list_shows_open_and_pending_tickets_by_default(): void
    {
        $key = $this->integrationKey(['tickets:read']);
        $this->ticket(['subject' => 'Open']);
        $this->ticket(['subject' => 'Pending', 'status' => 'pending']);
        $this->ticket(['subject' => 'Resolved', 'status' => 'resolved']);
        $this->ticket(['subject' => 'Closed', 'status' => 'closed']);

        $this->assertSame(['Open', 'Pending'], $this->subjects('/api/v1/tickets', $key));
        $this->assertSame(['Closed', 'Resolved'], $this->subjects('/api/v1/tickets?status=resolved,closed', $key));
    }

    public function test_the_ticket_list_filters_by_lists_of_status_priority_and_application(): void
    {
        $key = $this->integrationKey(['tickets:read']);
        $this->ticket(['subject' => 'Open web']);
        $this->ticket(['subject' => 'Pending web', 'status' => 'pending', 'priority' => 'high']);
        $this->ticket(['subject' => 'Urgent portal', 'priority' => 'urgent', 'application_id' => $this->portal->id]);

        $this->assertSame(['Pending web'], $this->subjects('/api/v1/tickets?status=pending', $key));
        $this->assertSame(['Open web', 'Pending web'], $this->subjects('/api/v1/tickets?application=company-website', $key));
        $this->assertSame(['Open web', 'Pending web', 'Urgent portal'], $this->subjects('/api/v1/tickets?application=company-website,customer-portal', $key));
        $this->assertSame(['Pending web', 'Urgent portal'], $this->subjects('/api/v1/tickets?priority=high,urgent', $key));
    }

    public function test_the_ticket_list_leaves_out_inactive_systems(): void
    {
        $key = $this->integrationKey(['tickets:read']);
        $this->ticket(['subject' => 'Portal']);
        $this->ticket(['subject' => 'Web', 'application_id' => $this->web->id]);
        $this->portal->update(['is_active' => false]);
        Ticket::where('subject', 'Portal')->update(['application_id' => $this->portal->id]);

        $this->assertSame(['Web'], $this->subjects('/api/v1/tickets', $key));
    }

    public function test_the_ticket_list_is_sorted_by_sla_due_time_with_no_sla_last(): void
    {
        $key = $this->integrationKey(['tickets:read']);
        $this->ticket(['subject' => 'No SLA, older'])->forceFill(['created_at' => now()->subDay()])->saveQuietly();
        $this->ticket(['subject' => 'Due later', 'sla_due_at' => now()->addHours(5)]);
        $this->ticket(['subject' => 'No SLA, newer']);
        $this->ticket(['subject' => 'Due soon', 'sla_due_at' => now()->addHour()]);

        $response = $this->withToken($key)->getJson('/api/v1/tickets')->assertOk();

        $this->assertSame(
            ['Due soon', 'Due later', 'No SLA, newer', 'No SLA, older'],
            array_column($response->json('data'), 'subject'),
        );
    }

    public function test_sla_at_risk_means_due_within_two_hours_not_breached_and_not_paused(): void
    {
        $key = $this->integrationKey(['tickets:read']);
        $this->ticket(['subject' => 'Breached', 'sla_due_at' => now()->subHour(), 'sla_breached_at' => now()->subHour()]);
        $this->ticket(['subject' => 'Due soon', 'sla_due_at' => now()->addMinutes(90)]);
        $this->ticket(['subject' => 'Due later', 'sla_due_at' => now()->addHours(3)]);
        $this->ticket(['subject' => 'Paused', 'sla_due_at' => now()->addMinutes(30), 'sla_paused_at' => now()]);
        $this->ticket(['subject' => 'No SLA']);

        $this->assertSame(['Due soon'], $this->subjects('/api/v1/tickets?sla=at-risk', $key));
        $this->assertSame(['Breached'], $this->subjects('/api/v1/tickets?sla=breached', $key));
    }

    public function test_the_ticket_list_pages(): void
    {
        $key = $this->integrationKey(['tickets:read']);
        foreach (range(1, 3) as $number) {
            $this->ticket(['subject' => "Ticket {$number}"]);
        }

        $this->withToken($key)->getJson('/api/v1/tickets?per_page=2&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.page', 2)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.total', 3);
    }

    public function test_the_ticket_list_rejects_invalid_filters(): void
    {
        $key = $this->integrationKey(['tickets:read']);

        $this->withToken($key)->getJson('/api/v1/tickets?status=open,lost')->assertUnprocessable()->assertJsonValidationErrors('status.1');
        $this->withToken($key)->getJson('/api/v1/tickets?priority=nope')->assertUnprocessable()->assertJsonValidationErrors('priority.0');
        $this->withToken($key)->getJson('/api/v1/tickets?application=nope')->assertUnprocessable()->assertJsonValidationErrors('application.0');
        $this->withToken($key)->getJson('/api/v1/tickets?sla=late')->assertUnprocessable()->assertJsonValidationErrors('sla');
        $this->withToken($key)->getJson('/api/v1/tickets?per_page=101')->assertUnprocessable()->assertJsonValidationErrors('per_page');
    }

    public function test_ticket_detail_shows_the_thread_with_author_types(): void
    {
        $this->seed(PermissionSeeder::class);
        $agent = User::factory()->create(['name' => 'Alex Agent', 'role' => 'agent']);
        $agent->syncRoles(['agent']);
        // Any signed-in user who is not staff counts as a customer.
        $customer = User::factory()->create(['name' => 'Casey Customer', 'role' => 'customer']);

        $ticket = $this->ticket();
        TicketReply::create(['ticket_id' => $ticket->id, 'guest_name' => 'Jane Guest', 'guest_email' => 'jane@example.com', 'body' => 'Any news?']);
        $agentReply = TicketReply::create(['ticket_id' => $ticket->id, 'user_id' => $agent->id, 'body' => 'Looking into it.']);
        TicketReply::create(['ticket_id' => $ticket->id, 'user_id' => $customer->id, 'body' => 'Thanks.']);
        TicketAttachment::create([
            'ticket_id' => $ticket->id,
            'ticket_reply_id' => $agentReply->id,
            'original_name' => 'error-log.txt',
            'path' => 'tickets/error-log.txt',
            'mime_type' => 'text/plain',
            'size' => 2048,
        ]);

        $response = $this->withToken($this->integrationKey(['tickets:read']))
            ->getJson('/api/v1/tickets/'.$ticket->reference_id)
            ->assertOk()
            ->assertJsonPath('data.reference_id', $ticket->reference_id)
            ->assertJsonPath('data.description', 'The pay button does nothing.')
            ->assertJsonPath('data.requester', ['name' => 'Jane Guest', 'email' => 'jane@example.com'])
            ->assertJsonPath('data.thread.1.attachments', [['name' => 'error-log.txt', 'size' => 2048]])
            ->assertJsonPath('data.thread.0.attachments', []);

        $this->assertSame(
            [['Jane Guest', 'guest'], ['Alex Agent', 'agent'], ['Casey Customer', 'customer']],
            array_map(fn ($reply) => [$reply['author'], $reply['author_type']], $response->json('data.thread')),
        );
        // Reply authors' emails and attachment paths never leave Resolv.
        $this->assertStringNotContainsString($agent->email, $response->getContent());
        $this->assertStringNotContainsString('tickets/error-log.txt', $response->getContent());
    }

    public function test_internal_notes_need_the_read_internal_scope(): void
    {
        $this->seed(PermissionSeeder::class);
        $agent = User::factory()->create(['role' => 'agent']);
        $agent->syncRoles(['agent']);

        $ticket = $this->ticket();
        TicketReply::create(['ticket_id' => $ticket->id, 'user_id' => $agent->id, 'body' => 'Public reply']);
        TicketReply::create(['ticket_id' => $ticket->id, 'user_id' => $agent->id, 'body' => 'Internal note', 'is_internal' => true]);

        $this->withToken($this->integrationKey(['tickets:read']))
            ->getJson('/api/v1/tickets/'.$ticket->reference_id)
            ->assertOk()
            ->assertJsonCount(1, 'data.thread')
            ->assertJsonPath('data.thread.0.body', 'Public reply');

        $this->withToken($this->integrationKey(['tickets:read', 'tickets:read-internal']))
            ->getJson('/api/v1/tickets/'.$ticket->reference_id)
            ->assertOk()
            ->assertJsonCount(2, 'data.thread')
            ->assertJsonPath('data.thread.1.body', 'Internal note')
            ->assertJsonPath('data.thread.1.is_internal', true);
    }

    public function test_ticket_detail_returns_404_for_an_unknown_reference(): void
    {
        $this->withToken($this->integrationKey(['tickets:read']))
            ->getJson('/api/v1/tickets/TKT-UNKNOWN')
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }

    public function test_the_summary_counts_tickets_per_application(): void
    {
        $this->travelTo('2026-12-03 08:00:00');
        $archive = Application::create(['name' => 'Archive', 'slug' => 'archive', 'color' => '#000000', 'is_active' => false]);
        $this->ticket(['application_id' => $archive->id]);
        $this->ticket(['status' => 'closed', 'priority' => 'urgent']);

        $this->travelTo('2026-12-03 09:00:00');
        $this->ticket(['priority' => 'urgent', 'sla_due_at' => now()->subHour(), 'sla_breached_at' => now()->subHour()]);

        $this->travelTo('2026-12-03 10:00:00');
        $this->ticket(['status' => 'pending', 'sla_due_at' => now()->addHour()]);
        $this->ticket(['application_id' => $this->portal->id]);

        $this->withToken($this->integrationKey(['summary:read']))
            ->getJson('/api/v1/applications/summary')
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    [
                        'slug' => 'company-website', 'name' => 'Company Website',
                        'open' => 1, 'pending' => 1, 'urgent' => 1, 'sla_at_risk' => 1, 'sla_breached' => 1,
                        'oldest_open_at' => now()->setTime(9, 0)->toIso8601String(), 'customers' => [],
                    ],
                    [
                        'slug' => 'customer-portal', 'name' => 'Customer Portal',
                        'open' => 1, 'pending' => 0, 'urgent' => 0, 'sla_at_risk' => 0, 'sla_breached' => 0,
                        'oldest_open_at' => now()->toIso8601String(), 'customers' => [],
                    ],
                ],
                'generated_at' => now()->toIso8601String(),
            ]);
    }

    public function test_the_summary_has_no_oldest_open_time_without_open_tickets(): void
    {
        $this->ticket(['status' => 'resolved']);

        $this->withToken($this->integrationKey(['summary:read']))
            ->getJson('/api/v1/applications/summary')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'company-website')
            ->assertJsonPath('data.0.open', 0)
            ->assertJsonPath('data.0.oldest_open_at', null);
    }

    public function test_the_summary_lists_each_systems_customers_with_contact_names_and_roles_only(): void
    {
        $acme = Customer::create(['name' => 'Acme Ltd']);
        $beta = Customer::create(['name' => 'Beta Corp']);
        $acme->applications()->attach([$this->web->id, $this->portal->id]);
        $beta->applications()->attach($this->web->id);

        CustomerContact::create(['customer_id' => $acme->id, 'name' => 'Zara Ops', 'email' => 'zara@acme.test', 'phone' => '+27 11 555 0101', 'role' => 'IT manager']);
        CustomerContact::create(['customer_id' => $acme->id, 'name' => 'Ben Boss', 'email' => 'ben@acme.test', 'phone' => '+27 11 555 0102', 'role' => 'Director', 'is_default' => true]);

        $response = $this->withToken($this->integrationKey(['summary:read']))
            ->getJson('/api/v1/applications/summary')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'company-website')
            ->assertJsonPath('data.0.customers', [
                ['name' => 'Acme Ltd', 'contacts' => [
                    ['name' => 'Ben Boss', 'role' => 'Director'],
                    ['name' => 'Zara Ops', 'role' => 'IT manager'],
                ]],
                ['name' => 'Beta Corp', 'contacts' => []],
            ])
            ->assertJsonPath('data.1.slug', 'customer-portal')
            ->assertJsonPath('data.1.customers.0.name', 'Acme Ltd')
            ->assertJsonCount(1, 'data.1.customers');

        $this->assertStringNotContainsString('acme.test', $response->getContent());
        $this->assertStringNotContainsString('555', $response->getContent());
    }

    public function test_the_summary_query_count_does_not_grow_with_customers(): void
    {
        $key = $this->integrationKey(['summary:read']);

        $queries = function () use ($key): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->withToken($key)->getJson('/api/v1/applications/summary')->assertOk();

            return count(DB::getQueryLog());
        };

        $before = $queries();

        foreach (range(1, 5) as $number) {
            $customer = Customer::create(['name' => "Customer {$number}"]);
            $customer->applications()->attach([$this->web->id, $this->portal->id]);
            CustomerContact::create(['customer_id' => $customer->id, 'name' => "Contact {$number}", 'email' => "c{$number}@example.test"]);
        }

        $this->assertSame($before, $queries());
    }

    public function test_integration_keys_are_limited_to_120_requests_a_minute(): void
    {
        $this->assertSame(120, config('tickets.api.integration_rate_limit_per_minute'));
        $key = $this->integrationKey(['summary:read']);

        for ($request = 1; $request <= 120; $request++) {
            $this->withToken($key)->getJson('/api/v1/applications/summary')->assertOk();
        }

        $this->withToken($key)->getJson('/api/v1/applications/summary')->assertTooManyRequests();

        // Another integration key has its own allowance.
        $this->withToken($this->integrationKey(['summary:read']))->getJson('/api/v1/applications/summary')->assertOk();
    }

    public function test_intake_keeps_its_own_limit(): void
    {
        $this->assertSame(30, config('tickets.api.rate_limit_per_minute'));
        config(['tickets.api.integration_rate_limit_per_minute' => 1]);

        $integration = $this->integrationKey(['summary:read']);
        $this->withToken($integration)->getJson('/api/v1/applications/summary')->assertOk();
        $this->withToken($integration)->getJson('/api/v1/applications/summary')->assertTooManyRequests();

        [, $applicationKey] = ApiKey::issue($this->web, 'Contact form');
        $this->withToken($applicationKey)->postJson('/api/v1/tickets', [
            'name' => 'Jane Guest',
            'email' => 'jane@example.com',
            'subject' => 'Still works',
            'description' => 'Intake is not throttled by the integration limit.',
        ])->assertCreated();
    }
}
