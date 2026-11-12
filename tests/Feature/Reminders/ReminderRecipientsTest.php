<?php

namespace Tests\Feature\Reminders;

use App\Notifications\TicketAgentReminder;
use App\Notifications\TicketSlaBreached;
use App\Services\TicketRecipients;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ReminderRecipientsTest extends TestCase
{
    use RefreshDatabase, ReminderTestHelpers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->setUpReminderClock();
        Notification::fake();
    }

    public function test_the_assignee_is_reminded(): void
    {
        $agent = $this->userWithRole('agent');
        $teammate = $this->userWithRole('agent');
        $admin = $this->userWithRole('admin');
        $team = $this->teamWith([$agent, $teammate]);
        $this->ticket(['assigned_to' => $agent->id, 'team_id' => $team->id, 'created_at' => $this->daysAgo(2)]);

        $this->artisan('tickets:send-reminders')->assertSuccessful();

        Notification::assertSentTo($agent, TicketAgentReminder::class);
        Notification::assertNotSentTo([$teammate, $admin], TicketAgentReminder::class);
    }

    public function test_an_unassigned_ticket_reminds_the_available_members_of_its_team(): void
    {
        $available = $this->userWithRole('agent');
        $away = $this->userWithRole('agent', ['is_available' => false]);
        $outsider = $this->userWithRole('agent');
        $admin = $this->userWithRole('admin');
        $team = $this->teamWith([$available, $away]);
        $this->ticket(['team_id' => $team->id, 'created_at' => $this->daysAgo(2)]);

        $this->artisan('tickets:send-reminders')->assertSuccessful();

        Notification::assertSentTo($available, TicketAgentReminder::class);
        Notification::assertNotSentTo([$away, $outsider, $admin], TicketAgentReminder::class);
    }

    public function test_admins_are_reminded_when_the_team_has_nobody_available(): void
    {
        $away = $this->userWithRole('agent', ['is_available' => false]);
        $admin = $this->userWithRole('admin');
        $team = $this->teamWith([$away]);
        $this->ticket(['team_id' => $team->id, 'created_at' => $this->daysAgo(2)]);

        $this->artisan('tickets:send-reminders')->assertSuccessful();

        Notification::assertSentTo($admin, TicketAgentReminder::class);
        Notification::assertNotSentTo($away, TicketAgentReminder::class);
    }

    public function test_admins_are_reminded_about_tickets_without_a_team(): void
    {
        $admin = $this->userWithRole('admin');
        $this->ticket(['created_at' => $this->daysAgo(2)]);

        $this->artisan('tickets:send-reminders')->assertSuccessful();

        Notification::assertSentTo($admin, TicketAgentReminder::class);
    }

    public function test_sla_alerts_for_unassigned_tickets_go_to_the_team(): void
    {
        $member = $this->userWithRole('agent');
        $admin = $this->userWithRole('admin');
        $team = $this->teamWith([$member]);
        $this->ticket(['team_id' => $team->id, 'sla_due_at' => now()->subHour()]);

        $this->artisan('tickets:check-sla-breaches')->assertSuccessful();

        Notification::assertSentTo($member, TicketSlaBreached::class);
        Notification::assertNotSentTo($admin, TicketSlaBreached::class);
    }

    public function test_leads_fall_back_to_admins_when_the_team_has_none(): void
    {
        $lead = $this->userWithRole('agent');
        $admin = $this->userWithRole('admin');
        $withLead = $this->teamWith([], [$lead]);
        $withoutLead = $this->teamWith([$this->userWithRole('agent')]);

        $this->assertSame([$lead->id], TicketRecipients::leads($this->ticket(['team_id' => $withLead->id]))->pluck('id')->all());
        $this->assertSame([$admin->id], TicketRecipients::leads($this->ticket(['team_id' => $withoutLead->id]))->pluck('id')->all());
        $this->assertSame([$admin->id], TicketRecipients::leads($this->ticket())->pluck('id')->all());
    }
}
