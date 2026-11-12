<?php

namespace Tests\Feature\Sla;

use App\Models\Ticket;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BackfillSlaOutcomesTest extends TestCase
{
    use RefreshDatabase;

    public function test_finished_legacy_tickets_get_an_outcome_and_open_ones_are_left_alone(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-16 09:00', 'Africa/Johannesburg'));

        $resolved = Ticket::create(['subject' => 'Old', 'description' => 'Done', 'priority' => 'high', 'status' => 'open']);
        $open = Ticket::create(['subject' => 'Open', 'description' => 'Ongoing', 'priority' => 'high', 'status' => 'open']);

        // Simulate a ticket finished before outcomes and due dates were tracked.
        $resolved->forceFill([
            'status' => 'resolved',
            'resolved_at' => CarbonImmutable::parse('2026-11-16 11:00', 'Africa/Johannesburg')->utc(),
            'sla_due_at' => null,
            'sla_met' => null,
            'resolution_business_minutes' => null,
        ])->saveQuietly();

        $this->artisan('tickets:backfill-sla-outcomes')
            ->expectsOutputToContain('Recorded SLA outcome for 1 ticket(s).')
            ->assertSuccessful();

        $resolved->refresh();
        $this->assertNotNull($resolved->sla_due_at);
        $this->assertTrue($resolved->sla_met);
        $this->assertSame(120, $resolved->resolution_business_minutes);
        $this->assertNull($open->fresh()->resolution_business_minutes);
    }
}
