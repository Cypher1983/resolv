<?php

namespace Tests\Feature\Sla;

use App\Models\Ticket;
use App\Models\User;
use App\Services\SlaClock;
use Carbon\CarbonImmutable;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Seeded calendar Mon-Fri 08:00-16:30 SAST; high priority = 8h (480 business minutes).
 * A high ticket logged Monday 09:00 is due Tuesday 08:30.
 */
class SlaStatusDisplayTest extends TestCase
{
    use RefreshDatabase;

    private function at(string $time): void
    {
        $this->travelTo(CarbonImmutable::parse($time, 'Africa/Johannesburg'));
    }

    private function ticket(array $attributes = []): Ticket
    {
        $this->at('2026-11-16 09:00');

        return Ticket::create(array_merge([
            'subject' => 'Display',
            'description' => 'How is the SLA doing?',
            'priority' => 'high',
            'status' => 'open',
        ], $attributes));
    }

    private function state(Ticket $ticket): array
    {
        return (new SlaClock)->status($ticket->fresh());
    }

    public function test_running_ticket_reports_remaining_business_minutes(): void
    {
        $ticket = $this->ticket();
        $this->at('2026-11-16 10:00');

        $status = $this->state($ticket);

        $this->assertSame('running', $status['state']);
        $this->assertSame(420, $status['remaining_minutes']);
        $this->assertSame(480, $status['sla_minutes']);
    }

    public function test_last_fifth_of_the_sla_is_at_risk(): void
    {
        $ticket = $this->ticket();
        $this->at('2026-11-16 15:30');

        $this->assertSame('at_risk', $this->state($ticket)['state']);
    }

    public function test_overdue_ticket_is_breached(): void
    {
        $ticket = $this->ticket();
        $this->at('2026-11-17 10:00');

        $status = $this->state($ticket);

        $this->assertSame('breached', $status['state']);
        $this->assertSame(-90, $status['remaining_minutes']);
    }

    public function test_pending_ticket_is_paused(): void
    {
        $ticket = $this->ticket();
        $ticket->update(['status' => 'pending']);

        $this->assertSame('paused', $this->state($ticket)['state']);
    }

    public function test_resolved_tickets_report_met_or_missed(): void
    {
        $onTime = $this->ticket();
        $late = $this->ticket();

        $this->at('2026-11-16 12:00');
        $onTime->update(['status' => 'resolved', 'resolved_at' => now()]);

        $this->at('2026-11-18 12:00');
        $late->update(['status' => 'resolved', 'resolved_at' => now()]);

        $this->assertSame('met', $this->state($onTime)['state']);
        $this->assertSame('missed', $this->state($late)['state']);
    }

    public function test_ticket_page_and_list_include_the_sla_status(): void
    {
        $this->seed(PermissionSeeder::class);
        $agent = User::factory()->create(['role' => 'agent']);
        $agent->syncRoles(['agent']);
        $ticket = $this->ticket();
        $this->at('2026-11-16 10:00');

        $this->actingAs($agent)
            ->get(route('tickets.show', $ticket))
            ->assertInertia(fn (Assert $page) => $page->where('sla.state', 'running')->where('sla.remaining_minutes', 420));

        $this->actingAs($agent)
            ->get(route('tickets.index'))
            ->assertInertia(fn (Assert $page) => $page->where('tickets.data.0.sla.state', 'running'));
    }

    public function test_list_can_be_sorted_by_soonest_due_date(): void
    {
        $this->seed(PermissionSeeder::class);
        $agent = User::factory()->create(['role' => 'agent']);
        $agent->syncRoles(['agent']);

        $this->ticket(['subject' => 'Low later', 'priority' => 'low']);
        $this->ticket(['subject' => 'High sooner', 'priority' => 'high']);
        $this->ticket(['subject' => 'Medium middle', 'priority' => 'medium']);

        $this->actingAs($agent)
            ->get(route('tickets.index', ['sort' => 'due']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('tickets.data.0.subject', 'High sooner')
                ->where('tickets.data.1.subject', 'Medium middle')
                ->where('tickets.data.2.subject', 'Low later'));
    }
}
