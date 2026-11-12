<?php

namespace Tests\Feature\Reminders;

use App\Models\BusinessHour;
use App\Models\Ticket;
use App\Notifications\TicketEscalated;
use App\Notifications\TicketSlaBreached;
use App\Services\ReminderSettings;
use Carbon\CarbonImmutable;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class EscalationTest extends TestCase
{
    use RefreshDatabase, ReminderTestHelpers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->setUpReminderClock();
        Notification::fake();
    }

    private function escalatedFor(string $reason): \Closure
    {
        return fn (TicketEscalated $notification) => $notification->reason === $reason;
    }

    public function test_an_sla_breach_is_escalated_to_the_team_leads(): void
    {
        $agent = $this->userWithRole('agent');
        $lead = $this->userWithRole('agent');
        $team = $this->teamWith([$agent], [$lead]);
        $ticket = $this->ticket(['assigned_to' => $agent->id, 'team_id' => $team->id, 'sla_due_at' => now()->subHour()]);

        $this->artisan('tickets:check-sla-breaches')->assertSuccessful();

        Notification::assertSentTo($agent, TicketSlaBreached::class);
        Notification::assertSentTo($lead, TicketEscalated::class, $this->escalatedFor(TicketEscalated::SLA_BREACHED));
        Notification::assertNotSentTo($agent, TicketEscalated::class);
        $this->assertTrue(Activity::where('subject_id', $ticket->id)->where('event', 'escalated')->exists());
    }

    public function test_a_lead_who_is_also_the_assignee_is_not_told_twice(): void
    {
        $lead = $this->userWithRole('agent');
        $team = $this->teamWith([], [$lead]);
        $this->ticket(['assigned_to' => $lead->id, 'team_id' => $team->id, 'sla_due_at' => now()->subHour()]);

        $this->artisan('tickets:check-sla-breaches')->assertSuccessful();

        Notification::assertSentTo($lead, TicketSlaBreached::class);
        Notification::assertNotSentTo($lead, TicketEscalated::class);
    }

    public function test_an_ignored_reminder_is_escalated_once(): void
    {
        $agent = $this->userWithRole('agent');
        $lead = $this->userWithRole('agent');
        $team = $this->teamWith([$agent], [$lead]);
        $ticket = $this->ticket(['assigned_to' => $agent->id, 'team_id' => $team->id, 'agent_reminder_sent_at' => $this->daysAgo(1.5)]);

        $this->artisan('tickets:escalate')->assertSuccessful();
        $this->artisan('tickets:escalate')->assertSuccessful();

        Notification::assertSentToTimes($lead, TicketEscalated::class, 1);
        Notification::assertSentTo($lead, TicketEscalated::class, $this->escalatedFor(TicketEscalated::REMINDER_IGNORED));
        $this->assertNotNull($ticket->fresh()->escalated_at);
    }

    public function test_a_recent_reminder_is_not_escalated_yet(): void
    {
        $agent = $this->userWithRole('agent');
        $team = $this->teamWith([$agent], [$this->userWithRole('agent')]);
        $this->ticket(['assigned_to' => $agent->id, 'team_id' => $team->id, 'agent_reminder_sent_at' => $this->daysAgo(0.5)]);

        $this->artisan('tickets:escalate')->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_escalations_go_to_admins_when_the_team_has_no_lead(): void
    {
        $agent = $this->userWithRole('agent');
        $admin = $this->userWithRole('admin');
        $team = $this->teamWith([$agent]);
        $this->ticket(['assigned_to' => $agent->id, 'team_id' => $team->id, 'agent_reminder_sent_at' => $this->daysAgo(2)]);

        $this->artisan('tickets:escalate')->assertSuccessful();

        Notification::assertSentTo($admin, TicketEscalated::class);
    }

    public function test_a_ticket_left_unassigned_is_escalated(): void
    {
        $lead = $this->userWithRole('agent');
        $team = $this->teamWith([], [$lead]);
        $stale = $this->ticket(['team_id' => $team->id, 'created_at' => now()->subHours(5)]);
        $this->ticket(['team_id' => $team->id, 'created_at' => now()->subHours(3)]);

        $this->artisan('tickets:escalate')->assertSuccessful();

        Notification::assertSentToTimes($lead, TicketEscalated::class, 1);
        Notification::assertSentTo($lead, TicketEscalated::class, fn (TicketEscalated $n) => $n->ticket->is($stale) && $n->reason === TicketEscalated::UNASSIGNED);
    }

    public function test_unassigned_time_only_counts_business_hours(): void
    {
        BusinessHour::query()->update(['is_open' => false, 'opens_at' => null, 'closes_at' => null]);
        BusinessHour::whereBetween('weekday', [1, 5])->update(['is_open' => true, 'opens_at' => '08:00', 'closes_at' => '16:30']);
        $lead = $this->userWithRole('agent');
        $team = $this->teamWith([], [$lead]);

        // Logged Friday 15:00 SAST: 1.5 business hours on Friday, then none until Monday 08:00.
        $this->ticket(['team_id' => $team->id, 'created_at' => CarbonImmutable::parse('2026-11-13 15:00', 'Africa/Johannesburg')->utc()]);

        $this->travelTo(CarbonImmutable::parse('2026-11-16 09:00', 'Africa/Johannesburg'));
        $this->artisan('tickets:escalate')->assertSuccessful();
        Notification::assertNothingSent();

        $this->travelTo(CarbonImmutable::parse('2026-11-16 10:31', 'Africa/Johannesburg'));
        $this->artisan('tickets:escalate')->assertSuccessful();
        Notification::assertSentTo($lead, TicketEscalated::class);
    }

    public function test_a_staff_reply_allows_the_reminder_escalation_again(): void
    {
        $agent = $this->userWithRole('agent');
        $ticket = $this->ticket(['assigned_to' => $agent->id, 'escalated_at' => now()]);

        $this->actingAs($agent)->post(route('tickets.replies.store', $ticket), ['body' => 'Looking into it'])->assertSessionHasNoErrors();

        $this->assertNull($ticket->fresh()->escalated_at);
    }

    public function test_reassigning_allows_escalations_again(): void
    {
        $first = $this->userWithRole('agent');
        $second = $this->userWithRole('agent');
        $ticket = $this->ticket(['assigned_to' => $first->id, 'escalated_at' => now(), 'unassigned_escalated_at' => now()]);

        $ticket->update(['assigned_to' => $second->id]);

        $ticket->refresh();
        $this->assertNull($ticket->escalated_at);
        $this->assertNull($ticket->unassigned_escalated_at);
    }

    public function test_the_ticket_activity_shows_who_an_escalation_went_to(): void
    {
        $lead = $this->userWithRole('agent', ['name' => 'Lerato Lead']);
        $team = $this->teamWith([], [$lead]);
        $ticket = $this->ticket(['team_id' => $team->id, 'created_at' => now()->subHours(5)]);
        $this->artisan('tickets:escalate')->assertSuccessful();

        $this->actingAs($this->userWithRole('admin'))
            ->get(route('tickets.show', $ticket))
            ->assertInertia(fn ($page) => $page->where('activity', fn ($activity) => collect($activity)->contains(
                fn ($entry) => $entry['event'] === 'escalated'
                    && $entry['escalation']['reason'] === TicketEscalated::UNASSIGNED
                    && $entry['escalation']['recipients'] === ['Lerato Lead'],
            )));
    }

    public function test_zero_turns_escalations_off(): void
    {
        $agent = $this->userWithRole('agent');
        $lead = $this->userWithRole('agent');
        $team = $this->teamWith([$agent], [$lead]);
        $this->ticket(['assigned_to' => $agent->id, 'team_id' => $team->id, 'agent_reminder_sent_at' => $this->daysAgo(5)]);
        $this->ticket(['team_id' => $team->id, 'created_at' => $this->daysAgo(5)]);

        ReminderSettings::save(['escalate_ignored_reminder_days' => 0, 'escalate_unassigned_hours' => 0]);
        $this->artisan('tickets:escalate')->assertSuccessful();

        Notification::assertNothingSent();
        $this->assertSame(0, Ticket::whereNotNull('escalated_at')->orWhereNotNull('unassigned_escalated_at')->count());
    }
}
