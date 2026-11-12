<?php

namespace Tests\Feature\Sla;

use App\Models\Ticket;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Seeded calendar Mon-Fri 08:00-16:30 SAST; high priority = 8h. Logged Monday 09:00, due Tuesday 08:30.
 */
class SlaOutcomeTest extends TestCase
{
    use RefreshDatabase;

    private function at(string $time): void
    {
        $this->travelTo(CarbonImmutable::parse($time, 'Africa/Johannesburg'));
    }

    private function ticket(): Ticket
    {
        $this->at('2026-11-16 09:00');

        return Ticket::create([
            'subject' => 'Outcome',
            'description' => 'Did we make it?',
            'priority' => 'high',
            'status' => 'open',
        ]);
    }

    public function test_resolving_in_time_records_a_met_sla_and_business_duration(): void
    {
        $ticket = $this->ticket();

        $this->at('2026-11-16 12:30');
        $ticket->update(['status' => 'resolved', 'resolved_at' => now()]);

        $ticket->refresh();
        $this->assertTrue($ticket->sla_met);
        $this->assertSame(210, $ticket->resolution_business_minutes);
    }

    public function test_resolving_late_records_a_missed_sla(): void
    {
        $ticket = $this->ticket();

        $this->at('2026-11-17 10:00');
        $ticket->update(['status' => 'resolved', 'resolved_at' => now()]);

        $ticket->refresh();
        $this->assertFalse($ticket->sla_met);
        $this->assertSame(450 + 120, $ticket->resolution_business_minutes);
    }

    public function test_closing_without_resolving_uses_the_close_time(): void
    {
        $ticket = $this->ticket();

        $this->at('2026-11-16 10:00');
        $ticket->update(['status' => 'closed', 'closed_at' => now()]);

        $this->assertSame(60, $ticket->fresh()->resolution_business_minutes);
    }

    public function test_time_waiting_on_the_customer_is_excluded(): void
    {
        $ticket = $this->ticket();

        $this->at('2026-11-16 10:00');
        $ticket->update(['status' => 'pending']);

        $this->at('2026-11-18 10:00');
        $ticket->update(['status' => 'open']);

        $this->at('2026-11-18 11:00');
        $ticket->update(['status' => 'resolved', 'resolved_at' => now()]);

        $ticket->refresh();
        $this->assertTrue($ticket->sla_met);
        $this->assertSame(120, $ticket->resolution_business_minutes);
    }

    public function test_resolving_straight_from_pending_resumes_the_clock_first(): void
    {
        $ticket = $this->ticket();

        $this->at('2026-11-16 10:00');
        $ticket->update(['status' => 'pending']);

        $this->at('2026-11-20 10:00');
        $ticket->update(['status' => 'resolved', 'resolved_at' => now()]);

        $ticket->refresh();
        $this->assertTrue($ticket->sla_met);
        $this->assertSame(60, $ticket->resolution_business_minutes);
    }

    public function test_reopening_clears_the_outcome_and_closing_later_keeps_the_first_result(): void
    {
        $ticket = $this->ticket();

        $this->at('2026-11-16 12:00');
        $ticket->update(['status' => 'resolved', 'resolved_at' => now()]);

        $ticket->update(['status' => 'closed', 'closed_at' => now()->addDay()]);
        $this->assertSame(180, $ticket->fresh()->resolution_business_minutes);

        $ticket->update(['status' => 'open', 'resolved_at' => null]);
        $ticket->refresh();
        $this->assertNull($ticket->sla_met);
        $this->assertNull($ticket->resolution_business_minutes);
    }
}
