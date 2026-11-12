<?php

namespace Tests\Feature;

use App\Models\Tag;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TicketActivityLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
    }

    private function makeUser(string $role): User
    {
        Role::findOrCreate($role, 'web');

        $user = User::factory()->create(['role' => $role]);
        $user->syncRoles([$role]);

        return $user;
    }

    private function makeTicket(User $owner, array $overrides = []): Ticket
    {
        return Ticket::create(array_merge([
            'subject'     => 'Printer offline',
            'description' => 'The office printer is not responding.',
            'priority'    => 'medium',
            'status'      => 'open',
            'user_id'     => $owner->id,
        ], $overrides));
    }

    public function test_updating_a_logged_field_records_old_and_new_values(): void
    {
        $agent = $this->makeUser('agent');
        $ticket = $this->makeTicket($this->makeUser('customer'));

        $this->actingAs($agent)
            ->patch(route('tickets.update', $ticket), ['priority' => 'high'])
            ->assertRedirect();

        $activity = Activity::where('subject_id', $ticket->id)->where('event', 'updated')->sole();

        $this->assertSame('ticket', $activity->log_name);
        $this->assertSame($agent->id, $activity->causer_id);
        $this->assertSame('medium', $activity->attribute_changes['old']['priority']);
        $this->assertSame('high', $activity->attribute_changes['attributes']['priority']);
    }

    public function test_changes_to_unlogged_fields_are_not_recorded(): void
    {
        $ticket = $this->makeTicket($this->makeUser('customer'));

        $ticket->update(['first_replied_at' => now()]);

        $this->assertFalse(Activity::where('subject_id', $ticket->id)->where('event', 'updated')->exists());
    }

    public function test_tag_changes_record_added_and_removed_names(): void
    {
        $agent = $this->makeUser('agent');
        $ticket = $this->makeTicket($this->makeUser('customer'));
        $bug = Tag::create(['name' => 'bug', 'color' => '#DC2626']);
        $vip = Tag::create(['name' => 'vip', 'color' => '#7C3AED']);
        $ticket->tags()->attach($bug);

        $this->actingAs($agent)
            ->patch(route('tickets.update', $ticket), ['tag_ids' => [$vip->id]])
            ->assertRedirect();

        $activity = Activity::where('subject_id', $ticket->id)->where('event', 'tags_updated')->sole();

        $this->assertSame(['vip'], $activity->getProperty('added'));
        $this->assertSame(['bug'], $activity->getProperty('removed'));
    }

    public function test_resubmitting_the_same_tags_records_nothing(): void
    {
        $agent = $this->makeUser('agent');
        $ticket = $this->makeTicket($this->makeUser('customer'));
        $tag = Tag::create(['name' => 'bug', 'color' => '#DC2626']);
        $ticket->tags()->attach($tag);

        $this->actingAs($agent)
            ->patch(route('tickets.update', $ticket), ['tag_ids' => [$tag->id]])
            ->assertRedirect();

        $this->assertFalse(Activity::where('event', 'tags_updated')->exists());
    }

    public function test_staff_see_the_activity_timeline_with_resolved_names(): void
    {
        $agent = $this->makeUser('agent');
        $assignee = $this->makeUser('agent');
        $ticket = $this->makeTicket($this->makeUser('customer'));

        $this->actingAs($agent)->patch(route('tickets.assign', $ticket), ['assigned_to' => $assignee->id]);

        $this->actingAs($agent)
            ->get(route('tickets.show', $ticket))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tickets/Show')
                ->where('activity.0.event', 'updated')
                ->where('activity.0.causer', $agent->name)
                ->where('activity.0.changes.0.field', 'Assignee')
                ->where('activity.0.changes.0.old', null)
                ->where('activity.0.changes.0.new', $assignee->name)
                ->where('activity.1.event', 'created'));
    }

    public function test_customers_do_not_receive_the_activity_timeline(): void
    {
        $customer = $this->makeUser('customer');
        $ticket = $this->makeTicket($customer);
        $ticket->update(['status' => 'pending']);

        $this->actingAs($customer)
            ->get(route('tickets.show', $ticket))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tickets/Show')
                ->has('activity', 0));
    }

    public function test_team_changes_appear_in_the_timeline_by_name(): void
    {
        $agent = $this->makeUser('agent');
        $team = Team::create(['name' => 'Platform', 'color' => '#2563EB']);
        $ticket = $this->makeTicket($this->makeUser('customer'));

        $ticket->update(['team_id' => $team->id]);

        $this->actingAs($agent)
            ->get(route('tickets.show', $ticket))
            ->assertInertia(fn (Assert $page) => $page
                ->where('activity.0.changes.0.field', 'Team')
                ->where('activity.0.changes.0.new', 'Platform'));
    }
}
