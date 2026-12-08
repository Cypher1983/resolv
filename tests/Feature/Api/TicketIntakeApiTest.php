<?php

namespace Tests\Feature\Api;

use App\Models\ApiKey;
use App\Models\Application;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Team;
use App\Models\Ticket;
use App\Notifications\TicketSubmitted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class TicketIntakeApiTest extends TestCase
{
    use RefreshDatabase;

    private Application $application;

    private string $key;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $this->application = Application::create([
            'name' => 'Company Website',
            'slug' => 'company-website',
            'color' => '#2563EB',
            'is_active' => true,
        ]);

        [, $this->key] = ApiKey::issue($this->application, 'Contact form');
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Jane Visitor',
            'email' => 'jane@example.com',
            'subject' => 'Cannot log in',
            'description' => 'The login page keeps refreshing.',
        ], $overrides);
    }

    private function submit(array $payload, ?string $key = null): TestResponse
    {
        return $this->withToken($key ?? $this->key)->postJson('/api/v1/tickets', $payload);
    }

    public function test_a_valid_key_creates_a_guest_ticket_for_the_keys_system(): void
    {
        $response = $this->submit($this->payload());

        $ticket = Ticket::sole();

        $response->assertCreated()
            ->assertJsonPath('data.reference_id', $ticket->reference_id)
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.subject', 'Cannot log in')
            ->assertJsonStructure(['data' => ['reference_id', 'status', 'subject', 'track_url', 'created_at']]);

        $this->assertSame($this->application->id, $ticket->application_id);
        $this->assertSame('Jane Visitor', $ticket->guest_name);
        $this->assertSame('jane@example.com', $ticket->guest_email);
        $this->assertSame('medium', $ticket->priority);
        $this->assertNull($ticket->user_id);
        $this->assertStringContainsString('signature=', $response->json('data.track_url'));
    }

    public function test_the_requester_is_sent_a_confirmation(): void
    {
        $this->submit($this->payload())->assertCreated();

        Notification::assertSentTo(
            new AnonymousNotifiable,
            TicketSubmitted::class,
            fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'jane@example.com',
        );
    }

    public function test_the_key_can_be_sent_in_the_x_api_key_header(): void
    {
        $this->withHeader('X-Api-Key', $this->key)
            ->postJson('/api/v1/tickets', $this->payload())
            ->assertCreated();
    }

    public function test_the_key_records_when_it_was_last_used(): void
    {
        $this->submit($this->payload())->assertCreated();

        $this->assertNotNull(ApiKey::sole()->last_used_at);
    }

    public function test_a_missing_key_is_rejected(): void
    {
        $this->postJson('/api/v1/tickets', $this->payload())
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Invalid or missing API key.');

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_an_unknown_key_is_rejected(): void
    {
        $this->submit($this->payload(), 'rsv_not-a-real-key')->assertUnauthorized();

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_a_revoked_key_is_rejected(): void
    {
        ApiKey::sole()->revoke();

        $this->submit($this->payload())->assertUnauthorized();

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_a_key_for_an_inactive_system_is_rejected(): void
    {
        $this->application->update(['is_active' => false]);

        $this->submit($this->payload())
            ->assertForbidden()
            ->assertJsonPath('message', 'This system is not accepting tickets.');
    }

    public function test_a_key_for_a_deleted_system_is_rejected(): void
    {
        $this->application->delete();

        $this->submit($this->payload())->assertUnauthorized();
    }

    public function test_errors_are_json_even_without_an_accept_header(): void
    {
        $this->withToken($this->key)
            ->post('/api/v1/tickets', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'subject', 'description']);
    }

    public function test_invalid_input_is_rejected(): void
    {
        $this->submit($this->payload(['email' => 'not-an-email', 'category_id' => 999]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'category_id']);

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_a_category_can_be_chosen(): void
    {
        $category = Category::create(['name' => 'Billing', 'color' => '#2563EB']);

        $this->submit($this->payload(['category_id' => $category->id]))->assertCreated();

        $this->assertSame($category->id, Ticket::sole()->category_id);
    }

    public function test_a_deleted_category_is_rejected(): void
    {
        $category = Category::create(['name' => 'Billing', 'color' => '#2563EB']);
        $category->delete();

        $this->submit($this->payload(['category_id' => $category->id]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category_id']);

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_the_payload_cannot_choose_another_system_or_priority(): void
    {
        $other = Application::create(['name' => 'CRM', 'slug' => 'crm', 'is_active' => true]);

        $this->submit($this->payload(['application_id' => $other->id, 'priority' => 'urgent']))->assertCreated();

        $ticket = Ticket::sole();
        $this->assertSame($this->application->id, $ticket->application_id);
        $this->assertSame('medium', $ticket->priority);
    }

    public function test_attachments_are_stored(): void
    {
        Storage::fake('local');

        $this->withToken($this->key)->post('/api/v1/tickets', $this->payload([
            'attachments' => [
                UploadedFile::fake()->create('screenshot.png', 120, 'image/png'),
                UploadedFile::fake()->create('log.txt', 4, 'text/plain'),
            ],
        ]))->assertCreated();

        $ticket = Ticket::sole();

        $this->assertCount(2, $ticket->attachments);
        $ticket->attachments->each(fn ($attachment) => Storage::disk('local')->assertExists($attachment->path));
    }

    public function test_disallowed_attachment_types_are_rejected(): void
    {
        Storage::fake('local');

        $this->withToken($this->key)->post('/api/v1/tickets', $this->payload([
            'attachments' => [UploadedFile::fake()->create('script.exe', 10, 'application/x-msdownload')],
        ]))->assertUnprocessable()->assertJsonValidationErrors(['attachments.0']);
    }

    public function test_the_ticket_is_routed_to_the_systems_team(): void
    {
        $team = Team::create(['name' => 'Web', 'color' => '#2563EB']);
        $this->application->update(['team_id' => $team->id]);

        $this->submit($this->payload())->assertCreated();

        $this->assertSame($team->id, Ticket::sole()->team_id);
    }

    public function test_the_ticket_is_linked_to_a_known_customer(): void
    {
        $customer = Customer::create(['type' => 'company', 'name' => 'Acme', 'email' => 'jane@example.com']);

        $this->submit($this->payload())->assertCreated();

        $this->assertSame($customer->id, Ticket::sole()->customer_id);
    }

    public function test_requests_are_rate_limited(): void
    {
        config(['tickets.api.rate_limit_per_minute' => 2]);

        $this->submit($this->payload())->assertCreated();
        $this->submit($this->payload())->assertCreated();
        $this->submit($this->payload())->assertTooManyRequests();
    }
}
