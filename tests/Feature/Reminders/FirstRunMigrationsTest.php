<?php

namespace Tests\Feature\Reminders;

use App\Notifications\TicketCustomerReminder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class FirstRunMigrationsTest extends TestCase
{
    use RefreshDatabase, ReminderTestHelpers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->setUpReminderClock();
        Notification::fake();
    }

    private function runMigration(string $name): void
    {
        (require database_path("migrations/{$name}.php"))->up();
    }

    public function test_existing_stale_tickets_are_not_escalated_on_the_first_run(): void
    {
        $agent = $this->userWithRole('agent');
        $ignored = $this->ticket(['assigned_to' => $agent->id, 'agent_reminder_sent_at' => $this->daysAgo(10)]);
        $unassigned = $this->ticket(['created_at' => $this->daysAgo(10)]);
        $closed = $this->ticket(['status' => 'closed', 'closed_at' => $this->daysAgo(10)]);

        $this->runMigration('2026_11_12_140000_mark_existing_stale_tickets_as_escalated');
        $this->artisan('tickets:escalate')->assertSuccessful();

        Notification::assertNothingSent();
        $this->assertNotNull($ignored->fresh()->escalated_at);
        $this->assertNotNull($unassigned->fresh()->unassigned_escalated_at);
        $this->assertNull($closed->fresh()->unassigned_escalated_at);
    }

    public function test_pending_tickets_get_a_new_reminder_before_they_can_be_resolved(): void
    {
        $ticket = $this->ticket([
            'status' => 'pending',
            'created_at' => $this->daysAgo(30),
            'customer_reminder_sent_at' => $this->daysAgo(10),
        ]);

        $this->runMigration('2026_11_12_140100_resend_customer_reminders_without_resolve_warning');
        $this->artisan('tickets:auto-close')->assertSuccessful();
        $this->artisan('tickets:send-reminders')->assertSuccessful();

        $this->assertSame('pending', $ticket->fresh()->status);
        $this->assertTrue($ticket->fresh()->customer_reminder_sent_at->equalTo(now()->startOfSecond()));
        Notification::assertSentTimes(TicketCustomerReminder::class, 1);
    }

    public function test_old_resolved_tickets_are_closed_without_emailing_the_customer(): void
    {
        $old = $this->ticket(['status' => 'resolved', 'resolved_at' => $this->daysAgo(30)]);
        $recent = $this->ticket(['status' => 'resolved', 'resolved_at' => $this->daysAgo(2)]);

        $this->runMigration('2026_11_12_140200_close_old_resolved_tickets_quietly');
        $this->artisan('tickets:auto-close')->assertSuccessful();

        Notification::assertNothingSent();
        $this->assertSame('closed', $old->fresh()->status);
        $this->assertTrue($old->fresh()->resolved_at->equalTo($this->daysAgo(30)->startOfSecond()), 'Resolved date feeds reports, so it is kept.');
        $this->assertSame('resolved', $recent->fresh()->status);
        $this->assertStringContainsString('without emailing', Activity::where('subject_id', $old->id)->latest('id')->first()->getProperty('automation'));
    }
}
