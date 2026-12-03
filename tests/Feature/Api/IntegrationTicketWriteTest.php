<?php

namespace Tests\Feature\Api;

use App\Models\ApiKey;
use App\Models\Application;
use App\Models\Customer;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use App\Notifications\TicketCreated;
use App\Notifications\TicketSubmitted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class IntegrationTicketWriteTest extends TestCase
{
    use RefreshDatabase;

    private Application $web;

    private string $key;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $this->web = Application::create(['name' => 'Company Website', 'slug' => 'company-website', 'color' => '#2563EB', 'is_active' => true]);

        [, $this->key] = ApiKey::issueIntegration('WatchTowerX', ['tickets:write', 'tickets:read', 'tickets:read-internal']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'WatchTowerX',
            'email' => 'alerts@watchtowerx.example',
            'subject' => 'Company Website is down',
            'description' => 'No response since 09:46.',
            'application' => 'company-website',
            ...$overrides,
        ];
    }

    private function outage(string $ref = 'outage-1', array $overrides = []): array
    {
        return $this->payload(['source' => 'watchtowerx', 'external_ref' => $ref, ...$overrides]);
    }

    private function postTicket(array $payload, ?string $key = null)
    {
        return $this->withToken($key ?? $this->key)->postJson('/api/v1/tickets', $payload);
    }

    private function makeUser(string $role): User
    {
        Role::findOrCreate($role, 'web');

        $user = User::factory()->create(['role' => $role]);
        $user->syncRoles([$role]);

        return $user;
    }

    public function test_an_integration_key_opens_a_ticket_on_a_system_by_slug(): void
    {
        $response = $this->postTicket($this->payload())->assertCreated();

        $ticket = Ticket::sole();
        $this->assertSame($response->json('data.reference_id'), $ticket->reference_id);
        $this->assertSame($this->web->id, $ticket->application_id);
        $this->assertSame('medium', $ticket->priority);
        $this->assertSame('open', $ticket->status);
    }

    public function test_an_integration_ticket_response_links_to_the_staff_page(): void
    {
        $this->postTicket($this->payload())
            ->assertCreated()
            ->assertJsonPath('data.url', route('tickets.show', Ticket::sole()));
    }

    public function test_application_key_responses_do_not_link_to_the_staff_page(): void
    {
        [, $applicationKey] = ApiKey::issue($this->web, 'Contact form');

        $this->postTicket($this->payload(), $applicationKey)
            ->assertCreated()
            ->assertJsonMissingPath('data.url');
    }

    public function test_an_integration_may_open_a_ticket_without_a_requester(): void
    {
        $this->postTicket($this->outage('outage-1', ['name' => null, 'email' => null]))->assertCreated();

        $ticket = Ticket::sole();
        $this->assertNull($ticket->guest_name);
        $this->assertNull($ticket->guest_email);
        Notification::assertSentTimes(TicketSubmitted::class, 0);
    }

    public function test_a_requester_email_needs_a_name(): void
    {
        $this->postTicket($this->payload(['name' => null]))->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->postTicket($this->payload(['email' => 'not-an-email']))->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_application_keys_still_need_a_requester(): void
    {
        [, $applicationKey] = ApiKey::issue($this->web, 'Contact form');

        $this->postTicket($this->payload(['name' => null, 'email' => null]), $applicationKey)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email']);
    }

    public function test_the_external_reference_is_at_most_100_characters(): void
    {
        $this->postTicket($this->outage(str_repeat('x', 101)))->assertUnprocessable()->assertJsonValidationErrors('external_ref');
        $this->postTicket($this->outage(str_repeat('x', 100)))->assertCreated();
    }

    public function test_the_ticket_goes_to_the_systems_only_customer(): void
    {
        $acme = Customer::create(['name' => 'Acme Ltd']);
        $acme->applications()->attach($this->web->id);

        $this->postTicket($this->outage())->assertCreated();

        $this->assertSame($acme->id, Ticket::sole()->customer_id);
    }

    public function test_the_ticket_has_no_customer_when_the_system_has_several(): void
    {
        Customer::create(['name' => 'Acme Ltd'])->applications()->attach($this->web->id);
        Customer::create(['name' => 'Beta Corp'])->applications()->attach($this->web->id);

        $this->postTicket($this->outage())->assertCreated();

        $this->assertNull(Ticket::sole()->customer_id);
    }

    public function test_the_system_slug_is_required_and_must_exist(): void
    {
        $this->postTicket($this->payload(['application' => null]))->assertUnprocessable()->assertJsonValidationErrors('application');
        $this->postTicket($this->payload(['application' => 'nope']))->assertUnprocessable()->assertJsonValidationErrors('application');

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_an_inactive_system_does_not_accept_tickets(): void
    {
        $this->web->update(['is_active' => false]);

        $this->postTicket($this->payload())
            ->assertForbidden()
            ->assertJsonPath('message', 'This system is not accepting tickets.');

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_an_integration_key_sets_the_priority(): void
    {
        $this->postTicket($this->payload(['priority' => 'urgent']))->assertCreated();
        $this->assertSame('urgent', Ticket::sole()->priority);

        $this->postTicket($this->payload(['priority' => 'nope']))->assertUnprocessable()->assertJsonValidationErrors('priority');
    }

    public function test_application_keys_cannot_set_priority_or_source(): void
    {
        [, $applicationKey] = ApiKey::issue($this->web, 'Contact form');

        $this->postTicket($this->outage('outage-1', ['priority' => 'urgent']), $applicationKey)->assertCreated();

        $ticket = Ticket::sole();
        $this->assertSame('medium', $ticket->priority);
        $this->assertSame('open', $ticket->status);
        $this->assertNull($ticket->source);
        $this->assertNull($ticket->external_ref);
    }

    public function test_a_repeat_returns_the_existing_ticket_without_side_effects(): void
    {
        $first = $this->postTicket($this->outage())->assertCreated();
        $notificationsAfterFirst = count(Notification::sentNotifications());

        $repeat = $this->postTicket($this->outage())->assertOk();

        $this->assertSame($first->json('data.reference_id'), $repeat->json('data.reference_id'));
        $this->assertSame(1, Ticket::count());
        $this->assertCount($notificationsAfterFirst, Notification::sentNotifications());
    }

    public function test_a_different_external_reference_opens_a_new_ticket(): void
    {
        $this->postTicket($this->outage('outage-1'))->assertCreated();
        $this->postTicket($this->outage('outage-2'))->assertCreated();

        $this->assertSame(2, Ticket::count());
    }

    public function test_source_and_external_reference_come_together(): void
    {
        $this->postTicket($this->payload(['source' => 'watchtowerx']))->assertUnprocessable()->assertJsonValidationErrors('external_ref');
        $this->postTicket($this->payload(['external_ref' => 'outage-1']))->assertUnprocessable()->assertJsonValidationErrors('source');
    }

    public function test_a_deleted_ticket_still_counts_as_opened(): void
    {
        $this->postTicket($this->outage())->assertCreated();
        Ticket::sole()->delete();

        $this->postTicket($this->outage())->assertOk();

        $this->assertSame(1, Ticket::withTrashed()->count());
    }

    public function test_a_simultaneous_retry_returns_the_ticket_the_other_request_opened(): void
    {
        // Another request inserts the same outage after our lookup, just before our insert.
        $inserted = false;
        Ticket::creating(function (Ticket $ticket) use (&$inserted) {
            if (! $inserted && $ticket->external_ref === 'outage-1') {
                $inserted = true;
                Ticket::withoutEvents(fn () => Ticket::create([
                    'reference_id' => 'TKT-RACE',
                    'subject' => 'Company Website is down',
                    'description' => 'No response.',
                    'application_id' => $this->web->id,
                    'priority' => 'medium',
                    'status' => 'open',
                    'source' => 'watchtowerx',
                    'external_ref' => 'outage-1',
                ]));
            }
        });

        $this->postTicket($this->outage())
            ->assertOk()
            ->assertJsonPath('data.reference_id', 'TKT-RACE');

        $this->assertSame(1, Ticket::count());
    }

    public function test_watchtowerx_tickets_send_no_confirmation_email(): void
    {
        $this->postTicket($this->outage())->assertCreated();

        Notification::assertSentTimes(TicketSubmitted::class, 0);
    }

    public function test_tickets_from_other_sources_still_get_a_confirmation_email(): void
    {
        $this->postTicket($this->payload(['source' => 'statuspage', 'external_ref' => 'incident-9']))->assertCreated();

        Notification::assertSentTimes(TicketSubmitted::class, 1);
    }

    public function test_staff_are_still_told_about_watchtowerx_tickets(): void
    {
        $admin = $this->makeUser('admin');

        $this->postTicket($this->outage())->assertCreated();

        Notification::assertSentTo($admin, TicketCreated::class);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function postEvent(string $reference, array $overrides = [], ?string $key = null)
    {
        return $this->withToken($key ?? $this->key)->postJson("/api/v1/tickets/{$reference}/events", [
            'type' => 'recovered',
            'external_ref' => 'outage-1',
            'body' => 'Back up after 14 min.',
            'occurred_at' => '2026-12-03T10:00:00+02:00',
            ...$overrides,
        ]);
    }

    public function test_an_event_adds_an_internal_note_and_leaves_the_ticket_alone(): void
    {
        $this->postTicket($this->outage())->assertCreated();
        $ticket = Ticket::sole();
        $ticket->update(['status' => 'pending']);
        $notificationsBefore = count(Notification::sentNotifications());

        $this->postEvent($ticket->reference_id)
            ->assertCreated()
            ->assertJsonPath('data.reference_id', $ticket->reference_id)
            ->assertJsonPath('data.type', 'recovered')
            ->assertJsonPath('data.ticket_status', 'pending');

        $event = TicketReply::sole();
        $this->assertNull($event->user_id);
        $this->assertTrue($event->is_internal);
        $this->assertSame('WatchTowerX', $event->guest_name);
        $this->assertSame(TicketReply::SOURCE_INTEGRATION, $event->source);
        $this->assertSame("Recovered: Back up after 14 min.\n\nHappened at 2026-12-03T10:00:00+02:00", $event->body);

        $this->assertSame('pending', $ticket->fresh()->status);
        $this->assertCount($notificationsBefore, Notification::sentNotifications());
    }

    public function test_an_event_may_be_a_public_reply(): void
    {
        $this->postTicket($this->outage())->assertCreated();
        $reference = Ticket::sole()->reference_id;

        $this->postEvent($reference, ['internal' => false])->assertCreated();

        $this->assertFalse(TicketReply::sole()->is_internal);

        $this->withToken($this->key)
            ->getJson("/api/v1/tickets/{$reference}")
            ->assertOk()
            ->assertJsonPath('data.thread.0.author_type', 'integration')
            ->assertJsonPath('data.thread.0.is_internal', false);
    }

    public function test_a_repeated_event_returns_the_note_it_already_added(): void
    {
        $this->postTicket($this->outage())->assertCreated();
        $reference = Ticket::sole()->reference_id;

        $first = $this->postEvent($reference)->assertCreated();
        $repeat = $this->postEvent($reference)->assertOk();

        $this->assertSame($first->json('data.created_at'), $repeat->json('data.created_at'));
        $this->assertSame(1, TicketReply::count());

        $this->postEvent($reference, ['occurred_at' => '2026-12-03T11:00:00+02:00'])->assertCreated();
        $this->assertSame(2, TicketReply::count());
    }

    public function test_an_event_for_another_external_reference_is_a_conflict(): void
    {
        $this->postTicket($this->outage())->assertCreated();

        $this->postEvent(Ticket::sole()->reference_id, ['external_ref' => 'outage-2'])
            ->assertConflict()
            ->assertJsonStructure(['message']);

        $this->assertDatabaseCount('ticket_replies', 0);
    }

    public function test_an_update_event_reads_back_as_an_integration_entry(): void
    {
        $this->postTicket($this->outage())->assertCreated();
        $reference = Ticket::sole()->reference_id;

        $this->postEvent($reference, ['type' => 'update', 'body' => 'Still down.'])->assertCreated();

        $this->withToken($this->key)
            ->getJson("/api/v1/tickets/{$reference}")
            ->assertOk()
            ->assertJsonPath('data.thread.0.author_type', 'integration')
            ->assertJsonPath('data.thread.0.author', 'WatchTowerX')
            ->assertJsonPath('data.thread.0.body', "Update: Still down.\n\nHappened at 2026-12-03T10:00:00+02:00");
    }

    public function test_events_are_validated(): void
    {
        $this->postTicket($this->outage())->assertCreated();
        $reference = Ticket::sole()->reference_id;

        $this->postEvent($reference, ['type' => 'exploded'])->assertUnprocessable()->assertJsonValidationErrors('type');
        $this->postEvent($reference, ['body' => null])->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->postEvent($reference, ['external_ref' => null])->assertUnprocessable()->assertJsonValidationErrors('external_ref');
        $this->postEvent($reference, ['occurred_at' => null])->assertUnprocessable()->assertJsonValidationErrors('occurred_at');
        $this->postEvent($reference, ['internal' => 'maybe'])->assertUnprocessable()->assertJsonValidationErrors('internal');
        $this->postEvent('TKT-UNKNOWN')->assertNotFound();

        $this->assertDatabaseCount('ticket_replies', 0);
    }

    public function test_events_need_the_tickets_write_scope(): void
    {
        $this->postTicket($this->outage())->assertCreated();
        [, $readOnly] = ApiKey::issueIntegration('Reader', ['tickets:read']);

        $this->postEvent(Ticket::sole()->reference_id, [], $readOnly)->assertForbidden();

        $this->assertDatabaseCount('ticket_replies', 0);
    }

    public function test_staff_see_the_source_and_events_on_the_ticket_page(): void
    {
        $agent = $this->makeUser('agent');
        $this->postTicket($this->outage())->assertCreated();
        $ticket = Ticket::sole();

        $this->postEvent($ticket->reference_id, ['body' => 'Back up.'])->assertCreated();

        $this->actingAs($agent)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tickets/Show')
                ->where('ticket.source', 'watchtowerx')
                ->has('ticket.replies', 1)
                ->where('ticket.replies.0.source', 'integration')
                ->where('ticket.replies.0.is_internal', true)
                ->where('ticket.replies.0.body', "Recovered: Back up.\n\nHappened at 2026-12-03T10:00:00+02:00"));
    }
}
