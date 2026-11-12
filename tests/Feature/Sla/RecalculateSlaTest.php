<?php

namespace Tests\Feature\Sla;

use App\Models\BusinessHour;
use App\Models\Ticket;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecalculateSlaTest extends TestCase
{
    use RefreshDatabase;

    private function ticket(string $status): Ticket
    {
        $ticket = Ticket::create([
            'subject' => 'Legacy ticket',
            'description' => 'From before the SLA clock',
            'priority' => 'high',
            'status' => $status,
        ]);

        // Simulate data that predates the clock.
        $ticket->forceFill(['sla_due_at' => null, 'sla_paused_at' => null])->saveQuietly();

        return $ticket;
    }

    public function test_command_backfills_due_dates_for_unresolved_tickets_only(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-16 09:00', 'Africa/Johannesburg'));
        $open = $this->ticket('open');
        $closed = $this->ticket('closed');

        $this->artisan('tickets:recalculate-sla')
            ->expectsOutputToContain('Recalculated SLA for 1 ticket(s).')
            ->assertSuccessful();

        $this->assertNotNull($open->fresh()->sla_due_at);
        $this->assertNull($closed->fresh()->sla_due_at);
    }

    public function test_pending_legacy_tickets_start_their_pause_now(): void
    {
        $pending = $this->ticket('pending');

        $this->artisan('tickets:recalculate-sla')->assertSuccessful();

        $this->assertNotNull($pending->fresh()->sla_paused_at);
    }

    public function test_due_dates_follow_changed_business_hours(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-16 09:00', 'Africa/Johannesburg'));
        $ticket = $this->ticket('open');
        $this->artisan('tickets:recalculate-sla');
        $before = $ticket->fresh()->sla_due_at;

        BusinessHour::query()->update(['is_open' => true, 'opens_at' => '00:00', 'closes_at' => '24:00']);
        $this->artisan('tickets:recalculate-sla');

        $after = $ticket->fresh()->sla_due_at;
        $this->assertTrue($after->lessThan($before));
        $this->assertSame(
            CarbonImmutable::parse('2026-11-16 17:00', 'Africa/Johannesburg')->getTimestamp(),
            $after->getTimestamp()
        );
    }
}
