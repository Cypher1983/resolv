<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TicketCreatedDateFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);

        $this->agent = User::factory()->create(['role' => 'agent']);
        $this->agent->syncRoles(['agent']);
    }

    private function ticketCreatedAt(string $subject, string $createdAt): Ticket
    {
        $ticket = Ticket::create([
            'subject' => $subject,
            'description' => 'Date filter test',
            'priority' => 'medium',
            'status' => 'open',
        ]);

        $ticket->forceFill(['created_at' => $createdAt])->saveQuietly();

        return $ticket;
    }

    private function subjects(array $query): array
    {
        $subjects = [];

        $this->actingAs($this->agent)
            ->get(route('tickets.index', $query))
            ->assertInertia(function (Assert $page) use (&$subjects) {
                $subjects = collect($page->toArray()['props']['tickets']['data'])->pluck('subject')->sort()->values()->all();
            });

        return $subjects;
    }

    private function seedTickets(): void
    {
        $this->ticketCreatedAt('Before', '2026-11-30 12:00:00');
        $this->ticketCreatedAt('First day', '2026-12-01 12:00:00');
        $this->ticketCreatedAt('Middle', '2026-12-10 12:00:00');
        $this->ticketCreatedAt('Last day', '2026-12-20 12:00:00');
        $this->ticketCreatedAt('After', '2026-12-21 12:00:00');
    }

    public function test_date_range_limits_the_list_to_tickets_created_in_it(): void
    {
        $this->seedTickets();

        $this->assertSame(
            ['First day', 'Last day', 'Middle'],
            $this->subjects(['created_from' => '2026-12-01', 'created_to' => '2026-12-20']),
        );
    }

    public function test_either_end_of_the_range_can_be_used_alone(): void
    {
        $this->seedTickets();

        $this->assertSame(['After', 'Last day'], $this->subjects(['created_from' => '2026-12-20']));
        $this->assertSame(['Before', 'First day'], $this->subjects(['created_to' => '2026-12-01']));
    }

    public function test_status_counts_follow_the_date_range(): void
    {
        $this->seedTickets();

        $this->actingAs($this->agent)
            ->get(route('tickets.index', ['created_from' => '2026-12-01', 'created_to' => '2026-12-20']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('counts.all', 3)
                ->where('filters.created_from', '2026-12-01')
                ->where('filters.created_to', '2026-12-20'));
    }

    public function test_an_invalid_date_is_rejected(): void
    {
        $this->actingAs($this->agent)
            ->get(route('tickets.index', ['created_from' => 'not-a-date']))
            ->assertSessionHasErrors('created_from');
    }
}
