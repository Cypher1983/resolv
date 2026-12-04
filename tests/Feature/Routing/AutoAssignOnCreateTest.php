<?php

namespace Tests\Feature\Routing;

use App\Models\Application;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketAssigned;
use App\Notifications\TicketCreated;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AutoAssignOnCreateTest extends TestCase
{
    use RefreshDatabase;

    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        Notification::fake();

        $this->team = Team::create(['name' => 'Platform', 'color' => '#2563EB']);
    }

    private function user(string $role, ?Team $team = null): User
    {
        Role::findOrCreate($role, 'web');

        $user = User::factory()->create(['role' => $role]);
        $user->syncRoles([$role]);
        $team?->users()->attach($user);

        return $user;
    }

    private function category(?Team $team): Category
    {
        return Category::create(['name' => 'Bug', 'color' => '#DC2626', 'team_id' => $team?->id]);
    }

    private function submitGuestTicket(array $overrides = []): Ticket
    {
        $this->post(route('guest.tickets.store'), array_merge([
            'name' => 'Jane Visitor',
            'email' => 'jane@example.com',
            'subject' => 'Something is broken',
            'description' => 'Details here.',
        ], $overrides))->assertSessionHasNoErrors();

        return Ticket::latest('id')->firstOrFail();
    }

    public function test_guest_ticket_is_assigned_to_the_category_teams_agent(): void
    {
        $agent = $this->user('agent', $this->team);

        $ticket = $this->submitGuestTicket(['category_id' => $this->category($this->team)->id]);

        $this->assertSame($this->team->id, $ticket->team_id);
        $this->assertSame($agent->id, $ticket->assigned_to);
        $this->assertNotNull($agent->fresh()->last_assigned_at);
        Notification::assertSentTo($agent, TicketAssigned::class);
        Notification::assertNotSentTo($agent, TicketCreated::class);
    }

    public function test_customer_ticket_goes_to_the_application_specialist(): void
    {
        $application = Application::create(['name' => 'CRM', 'slug' => 'crm', 'is_active' => true, 'team_id' => $this->team->id]);
        $this->user('agent', $this->team);
        $specialist = $this->user('agent', $this->team);
        $specialist->supportedApplications()->attach($application);
        $customer = $this->user('customer');

        $this->actingAs($customer)->post(route('tickets.store'), [
            'subject' => 'CRM is down',
            'description' => 'Cannot log in.',
            'application_id' => $application->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame($specialist->id, Ticket::latest('id')->first()->assigned_to);
    }

    public function test_guest_ticket_falls_back_to_the_matched_customers_team(): void
    {
        $agent = $this->user('agent', $this->team);
        $customer = Customer::create(['type' => 'company', 'name' => 'Acme', 'email' => 'jane@example.com', 'is_active' => true]);
        $customer->teams()->attach($this->team);

        $ticket = $this->submitGuestTicket();

        $this->assertSame($customer->id, $ticket->customer_id);
        $this->assertSame($agent->id, $ticket->assigned_to);
    }

    public function test_other_team_members_are_not_notified_when_someone_is_assigned(): void
    {
        $this->user('agent', $this->team);
        $teammate = $this->user('agent', $this->team);
        $teammate->forceFill(['last_assigned_at' => now()])->save();

        $this->submitGuestTicket(['category_id' => $this->category($this->team)->id]);

        Notification::assertNothingSentTo($teammate);
    }

    public function test_admins_are_still_told_about_every_new_ticket(): void
    {
        $admin = $this->user('admin');
        $this->user('agent', $this->team);

        $this->submitGuestTicket(['category_id' => $this->category($this->team)->id]);

        Notification::assertSentTo($admin, TicketCreated::class, fn (TicketCreated $notification) => in_array(
            'You are receiving this because you are an administrator.',
            $notification->toMail($admin)->outroLines,
        ));
    }

    public function test_ticket_stays_in_the_team_queue_when_no_agent_is_available(): void
    {
        $member = $this->user('agent', $this->team);
        $member->update(['is_available' => false]);

        $ticket = $this->submitGuestTicket(['category_id' => $this->category($this->team)->id]);

        $this->assertSame($this->team->id, $ticket->team_id);
        $this->assertNull($ticket->assigned_to);
        Notification::assertSentTo($member, TicketCreated::class, fn (TicketCreated $notification) => in_array(
            "You are receiving this because you are in the {$this->team->name} team and nobody could be assigned automatically.",
            $notification->toMail($member)->outroLines,
        ));
    }

    public function test_ticket_without_any_team_link_stays_unrouted(): void
    {
        $admin = $this->user('admin');

        $ticket = $this->submitGuestTicket();

        $this->assertNull($ticket->team_id);
        $this->assertNull($ticket->assigned_to);
        Notification::assertSentTo($admin, TicketCreated::class);
    }

    public function test_disabling_auto_assign_still_sets_the_team_but_assigns_nobody(): void
    {
        config(['tickets.auto_assign.enabled' => false]);
        $agent = $this->user('agent', $this->team);

        $ticket = $this->submitGuestTicket(['category_id' => $this->category($this->team)->id]);

        $this->assertSame($this->team->id, $ticket->team_id);
        $this->assertNull($ticket->assigned_to);
        Notification::assertSentTo($agent, TicketCreated::class);
    }
}
