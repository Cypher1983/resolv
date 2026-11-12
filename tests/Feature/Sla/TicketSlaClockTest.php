<?php

namespace Tests\Feature\Sla;

use App\Models\Customer;
use App\Models\CustomerPrioritySla;
use App\Models\Priority;
use App\Models\Ticket;
use App\Services\SlaClock;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Business hours are the seeded Mon-Fri 08:00-16:30 SAST (510 minutes a day).
 * Seeded priorities: high = 8h, medium = 24h. 2026-11-16 is a Monday.
 */
class TicketSlaClockTest extends TestCase
{
    use RefreshDatabase;

    private function sast(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse($time, 'Africa/Johannesburg');
    }

    private function travelToSast(string $time): void
    {
        $this->travelTo($this->sast($time));
    }

    private function ticket(array $attributes = []): Ticket
    {
        return Ticket::create(array_merge([
            'subject' => 'SLA clock',
            'description' => 'Tick tock',
            'priority' => 'high',
            'status' => 'open',
        ], $attributes))->fresh();
    }

    private function assertDue(string $expectedSast, Ticket $ticket): void
    {
        $this->assertNotNull($ticket->sla_due_at, 'Ticket has no SLA due date');
        $this->assertSame(
            $this->sast($expectedSast)->getTimestamp(),
            $ticket->sla_due_at->getTimestamp(),
            "Expected due {$expectedSast} SAST, got {$ticket->sla_due_at->setTimezone('Africa/Johannesburg')}"
        );
    }

    public function test_due_date_is_set_in_business_time_when_a_ticket_is_created(): void
    {
        $this->travelToSast('2026-11-16 09:00');

        $this->assertDue('2026-11-17 08:30', $this->ticket());
    }

    public function test_tickets_created_as_pending_start_paused(): void
    {
        $this->travelToSast('2026-11-16 09:00');

        $this->assertNotNull($this->ticket(['status' => 'pending'])->sla_paused_at);
    }

    public function test_waiting_on_the_customer_pushes_the_due_date_back(): void
    {
        $this->travelToSast('2026-11-16 09:00');
        $ticket = $this->ticket();

        $this->travelToSast('2026-11-16 10:00');
        $ticket->update(['status' => 'pending']);
        $this->assertNotNull($ticket->fresh()->sla_paused_at);

        $this->travelToSast('2026-11-18 10:00');
        $ticket->update(['status' => 'open']);

        $ticket->refresh();
        $this->assertNull($ticket->sla_paused_at);
        $this->assertSame(390 + 510 + 120, $ticket->sla_paused_minutes);
        $this->assertDue('2026-11-19 08:30', $ticket);
    }

    public function test_pausing_twice_keeps_the_original_pause_moment(): void
    {
        $this->travelToSast('2026-11-16 09:00');
        $ticket = $this->ticket(['status' => 'pending']);
        $pausedAt = $ticket->sla_paused_at;

        $this->travelToSast('2026-11-16 11:00');
        $ticket->update(['status' => 'pending', 'subject' => 'Still waiting']);

        $this->assertTrue($pausedAt->equalTo($ticket->fresh()->sla_paused_at));
    }

    public function test_changing_priority_recalculates_the_due_date(): void
    {
        $this->travelToSast('2026-11-16 09:00');
        $ticket = $this->ticket();

        $this->travelToSast('2026-11-16 09:30');
        $ticket->update(['priority' => 'medium']);

        $this->assertDue('2026-11-18 16:00', $ticket->fresh());
    }

    public function test_linking_a_customer_applies_their_sla_override(): void
    {
        $this->travelToSast('2026-11-16 09:00');
        $ticket = $this->ticket();
        $customer = Customer::create(['type' => 'company', 'name' => 'Acme', 'is_active' => true]);
        CustomerPrioritySla::create([
            'customer_id' => $customer->id,
            'priority_id' => Priority::where('slug', 'high')->value('id'),
            'time_to_resolve' => 2,
        ]);

        $ticket->update(['customer_id' => $customer->id]);

        $this->assertDue('2026-11-16 11:00', $ticket->fresh());
    }

    public function test_remaining_minutes_count_business_time_and_freeze_while_paused(): void
    {
        $this->travelToSast('2026-11-16 09:00');
        $ticket = $this->ticket();
        $clock = new SlaClock;

        $this->travelToSast('2026-11-16 10:00');
        $this->assertSame(420, $clock->remainingMinutes($ticket->fresh()));

        $ticket->update(['status' => 'pending']);
        $this->travelToSast('2026-11-17 15:00');
        $this->assertSame(420, $clock->remainingMinutes($ticket->fresh()));
    }

    public function test_remaining_minutes_go_negative_once_overdue(): void
    {
        $this->travelToSast('2026-11-16 09:00');
        $ticket = $this->ticket();

        $this->travelToSast('2026-11-17 09:30');

        $this->assertSame(-60, (new SlaClock)->remainingMinutes($ticket->fresh()));
    }
}
