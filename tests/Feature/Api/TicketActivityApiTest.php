<?php

namespace Tests\Feature\Api;

use App\Models\ApiKey;
use App\Models\Application;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TicketActivityApiTest extends TestCase
{
    use RefreshDatabase;

    private Application $web;

    private Application $portal;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->travelTo(Carbon::parse('2026-12-05 12:00:00'));

        $this->web = Application::create(['name' => 'Company Website', 'slug' => 'company-website', 'color' => '#2563EB', 'is_active' => true]);
        $this->portal = Application::create(['name' => 'Customer Portal', 'slug' => 'customer-portal', 'color' => '#16A34A', 'is_active' => true]);
    }

    /**
     * @param  list<string>  $scopes
     */
    private function integrationKey(array $scopes = ['tickets:read']): string
    {
        [, $plain] = ApiKey::issueIntegration('WatchTowerX', $scopes);

        return $plain;
    }

    /**
     * A guest ticket, opened by no signed-in user.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function ticket(string $subject, array $attributes = []): Ticket
    {
        return Ticket::create([
            'subject' => $subject,
            'description' => 'Something broke.',
            'application_id' => $this->web->id,
            'priority' => 'medium',
            'status' => 'open',
            'guest_name' => 'Jane Guest',
            'guest_email' => 'jane@example.com',
            ...$attributes,
        ]);
    }

    private function agent(string $name): User
    {
        return User::factory()->create(['name' => $name, 'role' => 'agent']);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return list<array<string, mixed>>
     */
    private function events(array $query = []): array
    {
        return $this->withToken($this->integrationKey())
            ->getJson('/api/v1/ticket-activity?'.http_build_query($query))
            ->assertOk()
            ->json('data');
    }

    public function test_the_activity_endpoint_needs_an_integration_key_with_the_tickets_read_scope(): void
    {
        [, $applicationKey] = ApiKey::issue($this->web, 'Contact form');

        $this->getJson('/api/v1/ticket-activity')->assertUnauthorized();
        $this->withToken($applicationKey)->getJson('/api/v1/ticket-activity')->assertForbidden();
        $this->withToken($this->integrationKey(['summary:read']))->getJson('/api/v1/ticket-activity')
            ->assertForbidden()
            ->assertJsonPath('message', 'This key does not have the tickets:read scope.');
        $this->withToken($this->integrationKey())->getJson('/api/v1/ticket-activity')->assertOk();
    }

    public function test_it_lists_opened_assigned_status_and_priority_events_newest_first(): void
    {
        $alex = $this->agent('Alex Agent');
        $sam = $this->agent('Sam Support');
        $ticket = $this->ticket('Checkout is broken');

        $this->travel(5)->minutes();
        $this->actingAs($alex);
        $ticket->update(['assigned_to' => $alex->id, 'status' => 'pending']);

        $this->travel(5)->minutes();
        $ticket->update(['assigned_to' => $sam->id, 'priority' => 'high']);

        $this->travel(5)->minutes();
        $ticket->update(['assigned_to' => null]);
        auth()->logout();

        $events = $this->events();

        $this->assertSame(
            [
                ['unassigned', 'Alex Agent', 'Sam Support', null],
                ['assigned', 'Alex Agent', 'Alex Agent', 'Sam Support'],
                ['priority', 'Alex Agent', 'medium', 'high'],
                ['assigned', 'Alex Agent', null, 'Alex Agent'],
                ['status', 'Alex Agent', 'open', 'pending'],
                ['opened', null, null, 'medium'],
            ],
            array_map(fn (array $event) => [$event['type'], $event['actor'], $event['from'], $event['to']], $events),
        );

        $this->assertSame([
            'type' => 'opened',
            'at' => '2026-12-05T12:00:00+00:00',
            'reference_id' => $ticket->reference_id,
            'subject' => 'Checkout is broken',
            'application' => ['slug' => 'company-website', 'name' => 'Company Website'],
            'actor' => null,
            'from' => null,
            'to' => 'medium',
            'url' => route('tickets.show', $ticket),
        ], $events[5]);
    }

    public function test_an_assignment_by_routing_is_an_event_without_an_actor(): void
    {
        $ticket = $this->ticket('Login fails');

        activity('ticket')
            ->performedOn($ticket)
            ->causedByAnonymous()
            ->event('routed')
            ->withProperties(['team' => 'Web', 'assignee' => 'Alex Agent', 'reason' => 'Fewest open tickets'])
            ->log('Ticket routed');
        activity('ticket')
            ->performedOn($ticket)
            ->causedByAnonymous()
            ->event('routed')
            ->withProperties(['team' => 'Web', 'assignee' => null, 'reason' => 'No available agent'])
            ->log('Ticket routed');

        $events = $this->events();

        $this->assertSame(['assigned', 'opened'], array_column($events, 'type'));
        $this->assertSame([null, 'Alex Agent'], [$events[0]['actor'], $events[0]['to']]);
    }

    public function test_tag_changes_and_other_entries_are_not_events(): void
    {
        $ticket = $this->ticket('Slow pages');
        activity('ticket')->performedOn($ticket)->event('tags_updated')->withProperties(['added' => ['bug'], 'removed' => []])->log('Tags updated');
        $ticket->update(['subject' => 'Very slow pages']);

        $this->assertSame(['opened'], array_column($this->events(), 'type'));
    }

    public function test_it_reads_the_last_24_hours_by_default_or_from_since(): void
    {
        $this->ticket('Two days ago');
        $this->travel(36)->hours();
        $this->ticket('Twelve hours ago');
        $this->travel(10)->hours();
        $this->ticket('Two hours ago');
        $this->travel(2)->hours();

        $this->assertSame(['Two hours ago', 'Twelve hours ago'], array_column($this->events(), 'subject'));
        $this->assertSame(['Two hours ago'], array_column($this->events(['since' => now()->subHours(3)->toIso8601String()]), 'subject'));
    }

    public function test_since_may_go_back_at_most_24_hours(): void
    {
        $this->withToken($this->integrationKey())
            ->getJson('/api/v1/ticket-activity?'.http_build_query(['since' => now()->subHours(25)->toIso8601String()]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['since' => 'since can go back at most 24 hours.']);

        $this->withToken($this->integrationKey())
            ->getJson('/api/v1/ticket-activity?'.http_build_query(['since' => now()->subHours(24)->subMinutes(2)->toIso8601String()]))
            ->assertOk();
    }

    public function test_it_filters_by_application_and_leaves_out_inactive_systems(): void
    {
        $this->ticket('On the website');
        $this->ticket('On the portal', ['application_id' => $this->portal->id]);
        $retired = Application::create(['name' => 'Old CRM', 'slug' => 'old-crm', 'color' => '#999999', 'is_active' => false]);
        $this->ticket('On a retired system', ['application_id' => $retired->id]);

        $this->assertEqualsCanonicalizing(['On the website', 'On the portal'], array_column($this->events(), 'subject'));
        $this->assertSame(['On the portal'], array_column($this->events(['application' => 'customer-portal']), 'subject'));
        $this->withToken($this->integrationKey())->getJson('/api/v1/ticket-activity?application=nope')->assertUnprocessable();
    }

    public function test_it_returns_at_most_limit_events(): void
    {
        foreach (range(1, 5) as $i) {
            $this->ticket("Ticket {$i}");
            $this->travel(1)->minutes();
        }

        $this->assertSame(['Ticket 5', 'Ticket 4'], array_column($this->events(['limit' => 2]), 'subject'));
        $this->withToken($this->integrationKey())->getJson('/api/v1/ticket-activity?limit=101')->assertUnprocessable();
    }
}
