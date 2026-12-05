<?php

namespace Tests\Feature\Api;

use App\Models\ApiKey;
use App\Models\Application;
use App\Models\Customer;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class FeedbackApiTest extends TestCase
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
    private function integrationKey(array $scopes = ['feedback:read']): string
    {
        [, $plain] = ApiKey::issueIntegration('WatchTowerX', $scopes);

        return $plain;
    }

    /**
     * A closed ticket, rated by its client when $rating is given.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function ticket(string $subject, ?int $rating = null, ?string $submittedAt = null, array $attributes = []): Ticket
    {
        $ticket = Ticket::create([
            'subject' => $subject,
            'description' => 'Something broke.',
            'application_id' => $this->web->id,
            'priority' => 'medium',
            'status' => 'closed',
            'guest_name' => 'Jane Guest',
            'guest_email' => 'jane@example.com',
            ...$attributes,
        ]);

        if ($rating !== null) {
            $ticket->forceFill([
                'csat_rating' => $rating,
                'csat_comment' => 'Comment on '.$subject,
                'csat_submitted_at' => $submittedAt ?? now(),
            ])->saveQuietly();
        }

        return $ticket;
    }

    public function test_the_feedback_endpoint_needs_an_integration_key_with_the_feedback_scope(): void
    {
        [, $applicationKey] = ApiKey::issue($this->web, 'Contact form');

        $this->getJson('/api/v1/feedback')->assertUnauthorized();
        $this->withToken($applicationKey)->getJson('/api/v1/feedback')->assertForbidden();
        $this->withToken($this->integrationKey(['tickets:read', 'summary:read']))->getJson('/api/v1/feedback')
            ->assertForbidden()
            ->assertJsonPath('message', 'This key does not have the feedback:read scope.');
        $this->withToken($this->integrationKey())->getJson('/api/v1/feedback')->assertOk();
    }

    public function test_it_lists_rated_tickets_newest_feedback_first(): void
    {
        $this->ticket('Not rated');
        $this->ticket('Older', 2, now()->subDays(2)->toDateTimeString());
        $this->ticket('Newest', 5, now()->subHour()->toDateTimeString());
        $this->ticket('Middle', 4, now()->subDay()->toDateTimeString());

        $response = $this->withToken($this->integrationKey())->getJson('/api/v1/feedback')->assertOk();

        $this->assertSame(['Newest', 'Middle', 'Older'], array_column($response->json('data'), 'subject'));
        $response->assertJsonPath('meta.total', 3);
    }

    public function test_each_item_carries_the_rating_comment_and_ticket_without_contact_details(): void
    {
        $customer = Customer::create(['name' => 'Acme Ltd']);
        $ticket = $this->ticket('Checkout is broken', 5, null, ['customer_id' => $customer->id]);

        $item = $this->withToken($this->integrationKey())->getJson('/api/v1/feedback')->assertOk()->json('data.0');

        $this->assertSame($ticket->reference_id, $item['reference_id']);
        $this->assertSame(5, $item['rating']);
        $this->assertSame('Comment on Checkout is broken', $item['comment']);
        $this->assertNotNull($item['submitted_at']);
        $this->assertSame(['slug' => 'company-website', 'name' => 'Company Website'], $item['application']);
        $this->assertSame(['id' => $customer->id, 'name' => 'Acme Ltd'], $item['customer']);
        $this->assertSame(route('tickets.show', $ticket), $item['url']);
        $this->assertArrayNotHasKey('guest_email', $item);
        $this->assertArrayNotHasKey('description', $item);
    }

    public function test_it_filters_by_application_and_leaves_out_inactive_systems(): void
    {
        $this->ticket('Website', 4);
        $this->ticket('Portal', 3, null, ['application_id' => $this->portal->id]);

        $key = $this->integrationKey();

        $this->assertSame(['Portal'], array_column(
            $this->withToken($key)->getJson('/api/v1/feedback?application=customer-portal')->assertOk()->json('data'),
            'subject',
        ));

        $this->portal->update(['is_active' => false]);

        $this->assertSame(['Website'], array_column(
            $this->withToken($key)->getJson('/api/v1/feedback')->assertOk()->json('data'),
            'subject',
        ));
    }

    public function test_it_pages_ten_by_default_and_caps_per_page_at_fifty(): void
    {
        foreach (range(1, 12) as $i) {
            $this->ticket('Ticket '.$i, 5, now()->subMinutes($i)->toDateTimeString());
        }

        $key = $this->integrationKey();

        $this->withToken($key)->getJson('/api/v1/feedback')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.per_page', 10);

        $this->withToken($key)->getJson('/api/v1/feedback?per_page=51')->assertUnprocessable();
        $this->withToken($key)->getJson('/api/v1/feedback?application=no-such-system')->assertUnprocessable();
    }
}
