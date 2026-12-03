<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Ticket;
use App\Models\User;
use App\Services\WatchTowerStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WatchTowerStatusTest extends TestCase
{
    use RefreshDatabase;

    private const STATUS_URL = 'https://watchtower.example/api/v1/systems/status';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'beacon.hub_url' => 'https://watchtower.example/api/v1/report',
            'services.watchtower.url' => null,
            'services.watchtower.status_token' => 'status-token',
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function fakeStatus(array $rows): void
    {
        Http::fake([self::STATUS_URL => Http::response(['data' => $rows, 'generated_at' => now()->toIso8601String()])]);
    }

    private function watchTower(): WatchTowerStatus
    {
        return app(WatchTowerStatus::class);
    }

    private function makeUser(string $role): User
    {
        Role::findOrCreate($role, 'web');

        $user = User::factory()->create(['role' => $role]);
        $user->syncRoles([$role]);

        return $user;
    }

    private function ticketOn(Application $application, ?User $owner = null): Ticket
    {
        return Ticket::create([
            'subject' => 'Checkout is broken',
            'description' => 'The pay button does nothing.',
            'priority' => 'medium',
            'status' => 'open',
            'application_id' => $application->id,
            'user_id' => ($owner ?? $this->makeUser('customer'))->id,
        ]);
    }

    public function test_it_calls_the_status_endpoint_with_the_status_token(): void
    {
        $this->fakeStatus([['application' => 'company-website', 'state' => 'up']]);

        $this->assertSame(['state' => 'up', 'down_since' => null], $this->watchTower()->forApplication('company-website'));

        Http::assertSent(fn (Request $request) => $request->url() === self::STATUS_URL
            && $request->hasHeader('Authorization', 'Bearer status-token')
            && $request->hasHeader('Accept', 'application/json'));
    }

    public function test_an_explicit_watchtower_url_wins_over_the_hub_url(): void
    {
        config(['services.watchtower.url' => 'https://status.example/']);
        Http::fake(['https://status.example/api/v1/systems/status' => Http::response(['data' => []])]);

        $this->watchTower()->forApplication('company-website');

        Http::assertSent(fn (Request $request) => $request->url() === 'https://status.example/api/v1/systems/status');
    }

    public function test_the_worst_state_wins_and_down_since_is_the_earliest(): void
    {
        $this->fakeStatus([
            ['application' => 'company-website', 'state' => 'up'],
            ['application' => 'company-website', 'state' => 'down', 'down_since' => '2026-12-03T09:40:00+00:00'],
            ['application' => 'company-website', 'state' => 'down', 'down_since' => '2026-12-03T09:28:00+00:00'],
            ['application' => 'customer-portal', 'state' => 'maintenance'],
            ['application' => 'customer-portal', 'state' => 'unknown'],
        ]);

        $website = $this->watchTower()->forApplication('company-website');

        $this->assertSame('down', $website['state']);
        $this->assertSame('2026-12-03T09:28:00+00:00', $website['down_since']->toIso8601String());
        $this->assertSame('maintenance', $this->watchTower()->forApplication('customer-portal')['state']);
    }

    public function test_an_unmonitored_application_or_unexpected_state_has_no_status(): void
    {
        $this->fakeStatus([['application' => 'company-website', 'state' => 'exploded']]);

        $this->assertNull($this->watchTower()->forApplication('company-website'));
        $this->assertNull($this->watchTower()->forApplication('not-monitored'));
    }

    public function test_the_answer_is_cached_for_60_seconds(): void
    {
        $this->fakeStatus([['application' => 'company-website', 'state' => 'up']]);

        $this->watchTower()->forApplication('company-website');
        $this->watchTower()->forApplication('customer-portal');
        Http::assertSentCount(1);

        $this->travel(61)->seconds();
        $this->watchTower()->forApplication('company-website');
        Http::assertSentCount(2);
    }

    public function test_an_unreachable_watchtowerx_means_no_status_and_is_not_retried_for_a_minute(): void
    {
        $attempts = 0;
        Http::fake(function () use (&$attempts) {
            $attempts++;

            throw new ConnectionException('Connection timed out after 3000 milliseconds');
        });

        $this->assertNull($this->watchTower()->forApplication('company-website'));
        $this->assertNull($this->watchTower()->forApplication('company-website'));

        $this->assertSame(1, $attempts);
    }

    public function test_an_error_response_means_no_status(): void
    {
        Http::fake([self::STATUS_URL => Http::response(['message' => 'Unauthenticated.'], 401)]);

        $this->assertNull($this->watchTower()->forApplication('company-website'));
    }

    public function test_nothing_is_fetched_until_the_status_token_is_set(): void
    {
        config(['services.watchtower.status_token' => null]);
        Http::fake();

        $this->assertNull($this->watchTower()->forApplication('company-website'));

        Http::assertNothingSent();
    }

    public function test_agents_get_the_status_after_the_page_loads(): void
    {
        $this->fakeStatus([['application' => 'company-website', 'state' => 'down', 'down_since' => '2026-12-03T09:28:04+00:00']]);
        $application = Application::create(['name' => 'Company Website', 'slug' => 'company-website', 'color' => '#2563EB', 'is_active' => true]);
        $ticket = $this->ticketOn($application);

        $this->actingAs($this->makeUser('agent'))
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->missing('systemStatus')
                ->loadDeferredProps(fn (Assert $reload) => $reload
                    ->where('systemStatus', ['state' => 'down', 'down_since' => '2026-12-03T09:28:04+00:00'])));
    }

    public function test_the_ticket_page_still_loads_when_watchtowerx_is_unreachable(): void
    {
        Http::fake(fn () => throw new ConnectionException('Connection refused'));
        $application = Application::create(['name' => 'Company Website', 'slug' => 'company-website', 'color' => '#2563EB', 'is_active' => true]);
        $ticket = $this->ticketOn($application);

        $this->actingAs($this->makeUser('agent'))
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->loadDeferredProps(fn (Assert $reload) => $reload->where('systemStatus', null)));
    }

    public function test_customers_never_get_the_status(): void
    {
        $this->fakeStatus([['application' => 'company-website', 'state' => 'down']]);
        $application = Application::create(['name' => 'Company Website', 'slug' => 'company-website', 'color' => '#2563EB', 'is_active' => true]);
        $customer = $this->makeUser('customer');
        $ticket = $this->ticketOn($application, $customer);

        $this->actingAs($customer)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('systemStatus', null));

        Http::assertNothingSent();
    }

    public function test_tickets_without_a_system_have_no_status(): void
    {
        Http::fake();
        $ticket = Ticket::create([
            'subject' => 'General question',
            'description' => 'Nothing to do with a system.',
            'priority' => 'medium',
            'status' => 'open',
            'user_id' => $this->makeUser('customer')->id,
        ]);

        $this->actingAs($this->makeUser('agent'))
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('systemStatus', null));

        Http::assertNothingSent();
    }
}
