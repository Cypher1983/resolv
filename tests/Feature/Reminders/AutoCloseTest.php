<?php

namespace Tests\Feature\Reminders;

use App\Notifications\TicketAutoResolved;
use App\Notifications\TicketClosed;
use App\Notifications\TicketCustomerReminder;
use App\Services\ReminderSettings;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class AutoCloseTest extends TestCase
{
    use RefreshDatabase, ReminderTestHelpers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->setUpReminderClock();
        Notification::fake();
    }

    public function test_a_pending_ticket_is_resolved_when_the_customer_never_replies(): void
    {
        $ticket = $this->ticket([
            'status' => 'pending',
            'customer_reminder_sent_at' => $this->daysAgo(8),
            'sla_due_at' => now()->addDays(3),
            'sla_paused_at' => $this->daysAgo(9),
        ]);

        $this->artisan('tickets:auto-close')->assertSuccessful();

        $ticket->refresh();
        $this->assertSame('resolved', $ticket->status);
        $this->assertTrue($ticket->resolved_at->equalTo(now()->startOfSecond()));
        $this->assertTrue($ticket->sla_met, 'The paused clock was within its deadline, so the SLA was met.');
        Notification::assertSentTo(new AnonymousNotifiable, TicketAutoResolved::class,
            fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'guest@example.com');
    }

    public function test_pending_tickets_inside_the_wait_or_without_a_reminder_are_left_alone(): void
    {
        $recent = $this->ticket(['status' => 'pending', 'customer_reminder_sent_at' => $this->daysAgo(6)]);
        $neverReminded = $this->ticket(['status' => 'pending', 'created_at' => $this->daysAgo(30)]);

        $this->artisan('tickets:auto-close')->assertSuccessful();

        $this->assertSame('pending', $recent->fresh()->status);
        $this->assertSame('pending', $neverReminded->fresh()->status);
        Notification::assertNothingSent();
    }

    public function test_a_resolved_ticket_is_closed_after_the_configured_days(): void
    {
        $old = $this->ticket(['status' => 'resolved', 'resolved_at' => $this->daysAgo(8)]);
        $recent = $this->ticket(['status' => 'resolved', 'resolved_at' => $this->daysAgo(2)]);

        $this->artisan('tickets:auto-close')->assertSuccessful();

        $this->assertSame('closed', $old->fresh()->status);
        $this->assertNotNull($old->fresh()->closed_at);
        $this->assertSame('resolved', $recent->fresh()->status);
        Notification::assertSentTimes(TicketClosed::class, 1);
    }

    public function test_a_ticket_resolved_automatically_is_not_closed_in_the_same_run(): void
    {
        $ticket = $this->ticket(['status' => 'pending', 'customer_reminder_sent_at' => $this->daysAgo(8)]);

        $this->artisan('tickets:auto-close')->assertSuccessful();

        $this->assertSame('resolved', $ticket->fresh()->status);
        Notification::assertSentTimes(TicketClosed::class, 0);
    }

    public function test_the_activity_log_says_why_the_system_changed_the_ticket(): void
    {
        $ticket = $this->ticket(['status' => 'resolved', 'resolved_at' => $this->daysAgo(8)]);

        $this->artisan('tickets:auto-close')->assertSuccessful();

        $entry = Activity::where('subject_id', $ticket->id)->latest('id')->first();
        $this->assertNull($entry->causer_id);
        $this->assertSame('Resolved 7 day(s) ago and not reopened.', $entry->getProperty('automation'));
        $this->assertSame('closed', $entry->attribute_changes['attributes']['status']);
    }

    public function test_zero_turns_auto_close_off(): void
    {
        $pending = $this->ticket(['status' => 'pending', 'customer_reminder_sent_at' => $this->daysAgo(30)]);
        $resolved = $this->ticket(['status' => 'resolved', 'resolved_at' => $this->daysAgo(30)]);

        ReminderSettings::save(['resolve_pending_days' => 0, 'close_resolved_days' => 0]);
        $this->artisan('tickets:auto-close')->assertSuccessful();

        $this->assertSame('pending', $pending->fresh()->status);
        $this->assertSame('resolved', $resolved->fresh()->status);
    }

    public function test_the_customer_reminder_states_when_the_ticket_will_be_resolved(): void
    {
        $ticket = $this->ticket(['status' => 'pending']);

        $mail = (new TicketCustomerReminder($ticket, 1))->toMail(new AnonymousNotifiable);
        $this->assertStringContainsString('within 7 day(s)', implode(' ', $mail->outroLines));

        ReminderSettings::save(['resolve_pending_days' => 0]);
        $mail = (new TicketCustomerReminder($ticket, 1))->toMail(new AnonymousNotifiable);
        $this->assertStringNotContainsString("we'll mark the ticket as resolved", implode(' ', $mail->outroLines));
        $this->assertStringContainsString('no action is needed', implode(' ', $mail->outroLines));
    }
}
