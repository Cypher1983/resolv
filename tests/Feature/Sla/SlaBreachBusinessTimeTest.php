<?php

namespace Tests\Feature\Sla;

use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketSlaBreached;
use App\Notifications\TicketSlaWarning;
use Carbon\CarbonImmutable;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Seeded calendar: Mon-Fri 08:00-16:30 SAST. High priority = 8 business hours.
 * A high ticket logged Monday 09:00 is due Tuesday 08:30; its 80% warning falls Monday 15:24.
 */
class SlaBreachBusinessTimeTest extends TestCase
{
    use RefreshDatabase;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        Notification::fake();

        $this->agent = User::factory()->create(['role' => 'agent']);
        $this->agent->syncRoles(['agent']);
    }

    private function at(string $time): void
    {
        $this->travelTo(CarbonImmutable::parse($time, 'Africa/Johannesburg'));
    }

    private function ticket(): Ticket
    {
        $this->at('2026-11-16 09:00');

        return Ticket::create([
            'subject' => 'Business time',
            'description' => 'Overnight is not overdue',
            'priority' => 'high',
            'status' => 'open',
            'assigned_to' => $this->agent->id,
        ]);
    }

    private function check(): void
    {
        $this->artisan('tickets:check-sla-breaches')->assertSuccessful();
    }

    public function test_overnight_hours_do_not_count_towards_a_breach(): void
    {
        $ticket = $this->ticket();

        // Eight calendar hours later, but only 7.5 business hours have passed.
        $this->at('2026-11-16 17:00');
        $this->check();

        Notification::assertNotSentTo($this->agent, TicketSlaBreached::class);
        $this->assertNull($ticket->fresh()->sla_breached_at);
    }

    public function test_breach_is_raised_once_business_time_runs_out(): void
    {
        $ticket = $this->ticket();

        $this->at('2026-11-17 08:31');
        $this->check();

        Notification::assertSentTo($this->agent, TicketSlaBreached::class);
        $this->assertNotNull($ticket->fresh()->sla_breached_at);
    }

    public function test_warning_is_raised_at_80_percent_of_business_time(): void
    {
        $ticket = $this->ticket();

        $this->at('2026-11-16 15:20');
        $this->check();
        Notification::assertNotSentTo($this->agent, TicketSlaWarning::class);

        $this->at('2026-11-16 15:25');
        $this->check();
        Notification::assertSentTo($this->agent, TicketSlaWarning::class);
        $this->assertNotNull($ticket->fresh()->sla_warning_sent_at);
    }

    public function test_paused_tickets_never_breach(): void
    {
        $ticket = $this->ticket();
        $ticket->update(['status' => 'pending']);

        $this->at('2026-11-25 12:00');
        $this->check();

        Notification::assertNothingSent();
        $this->assertNull($ticket->fresh()->sla_breached_at);
    }
}
