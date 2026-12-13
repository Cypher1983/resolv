<?php

namespace Tests\Feature\Api;

use App\Models\ApiKey;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketAssigned;
use App\Notifications\TicketPriorityChanged;
use App\Notifications\TicketUnassigned;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class IntegrationTicketManageTest extends TestCase
{
    use RefreshDatabase;

    private string $key;

    private User $agent;

    private Ticket $ticket;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->seed(PermissionSeeder::class);

        [, $this->key] = ApiKey::issueIntegration('WatchTowerX', ['tickets:manage']);

        $this->agent = $this->makeUser('agent', 'agent@resolv.example');
        $this->ticket = Ticket::create([
            'subject' => 'Company Website is down',
            'description' => 'No response since 09:46.',
            'priority' => 'medium',
            'status' => 'open',
            'user_id' => $this->makeUser('customer', 'customer@client.example')->id,
        ]);
    }

    private function makeUser(string $role, string $email): User
    {
        Role::findOrCreate($role, 'web');

        $user = User::factory()->create(['role' => $role, 'email' => $email]);
        $user->syncRoles([$role]);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function patchTicket(array $changes, ?string $key = null, string $actingAs = 'agent@resolv.example')
    {
        return $this->withToken($key ?? $this->key)
            ->patchJson('/api/v1/tickets/'.$this->ticket->reference_id, ['acting_as' => $actingAs, ...$changes]);
    }

    public function test_a_key_without_the_manage_scope_is_refused(): void
    {
        [, $writeKey] = ApiKey::issueIntegration('Other', ['tickets:write', 'tickets:read']);

        $this->patchTicket(['status' => 'pending'], $writeKey)->assertForbidden();

        $this->assertSame('open', $this->ticket->fresh()->status);
    }

    public function test_acting_as_must_be_staff(): void
    {
        $this->patchTicket(['status' => 'pending'], actingAs: 'customer@client.example')->assertForbidden();
        $this->patchTicket(['status' => 'pending'], actingAs: 'nobody@resolv.example')->assertForbidden();

        $this->assertSame('open', $this->ticket->fresh()->status);
    }

    public function test_an_unknown_ticket_is_not_found(): void
    {
        $this->withToken($this->key)
            ->patchJson('/api/v1/tickets/NOPE-1', ['acting_as' => 'agent@resolv.example', 'status' => 'pending'])
            ->assertNotFound();
    }

    public function test_at_least_one_change_is_required(): void
    {
        $this->patchTicket([])->assertUnprocessable()->assertJsonValidationErrors('status');
    }

    public function test_it_changes_the_status_as_the_acting_staff_member(): void
    {
        $this->patchTicket(['status' => 'resolved'])
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved');

        $ticket = $this->ticket->fresh();
        $this->assertSame('resolved', $ticket->status);
        $this->assertNotNull($ticket->resolved_at);

        $activity = Activity::where('subject_id', $ticket->id)->where('event', 'updated')->sole();
        $this->assertSame($this->agent->id, $activity->causer_id);
    }

    public function test_closing_is_left_to_the_web_app(): void
    {
        $this->patchTicket(['status' => 'closed'])->assertUnprocessable()->assertJsonValidationErrors('status');

        $this->assertSame('open', $this->ticket->fresh()->status);
    }

    public function test_it_changes_the_priority_and_tells_the_assignee(): void
    {
        $this->ticket->update(['assigned_to' => $this->agent->id]);

        $this->patchTicket(['priority' => 'high'])->assertOk()->assertJsonPath('data.priority', 'high');

        $this->assertSame('high', $this->ticket->fresh()->priority);
        Notification::assertSentTo($this->agent, TicketPriorityChanged::class);
    }

    public function test_an_unknown_priority_is_refused(): void
    {
        $this->patchTicket(['priority' => 'whenever'])->assertUnprocessable()->assertJsonValidationErrors('priority');
    }

    public function test_it_assigns_the_ticket_to_a_staff_member_by_email(): void
    {
        $this->patchTicket(['assignee' => 'agent@resolv.example'])
            ->assertOk()
            ->assertJsonPath('data.assignee.name', $this->agent->name);

        $this->assertSame($this->agent->id, $this->ticket->fresh()->assigned_to);
        Notification::assertSentTo($this->agent, TicketAssigned::class);
    }

    public function test_it_will_not_assign_to_a_customer(): void
    {
        $this->patchTicket(['assignee' => 'customer@client.example'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('assignee');

        $this->assertNull($this->ticket->fresh()->assigned_to);
    }

    public function test_a_null_assignee_unassigns_the_ticket(): void
    {
        $this->ticket->update(['assigned_to' => $this->agent->id]);

        $this->patchTicket(['assignee' => null])->assertOk()->assertJsonPath('data.assignee', null);

        $this->assertNull($this->ticket->fresh()->assigned_to);
        Notification::assertSentTo($this->agent, TicketUnassigned::class);
    }
}
