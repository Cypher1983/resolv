<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function ticket(string $createdAt, ?string $firstRepliedAt): Ticket
    {
        $ticket = Ticket::create(['subject' => 'Dashboard', 'description' => 'Counts', 'priority' => 'medium', 'status' => 'open']);
        $ticket->forceFill(['created_at' => $createdAt, 'first_replied_at' => $firstRepliedAt])->save();

        return $ticket;
    }

    public function test_staff_dashboard_shows_the_average_first_reply_time(): void
    {
        $this->travelTo('2026-12-04 12:00:00');
        $this->seed(PermissionSeeder::class);

        Role::findOrCreate('agent', 'web');
        $agent = User::factory()->create(['role' => 'agent']);
        $agent->syncRoles(['agent']);

        $this->ticket('2026-12-01 08:00:00', '2026-12-01 09:00:00');
        $this->ticket('2026-12-02 08:00:00', '2026-12-02 11:00:00');
        $this->ticket('2026-12-03 08:00:00', null);
        $this->ticket('2026-10-01 08:00:00', '2026-10-05 08:00:00');

        $this->actingAs($agent)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('avgReplyHours', 2));
    }

    public function test_staff_dashboard_has_no_average_without_replies(): void
    {
        $this->seed(PermissionSeeder::class);

        Role::findOrCreate('agent', 'web');
        $agent = User::factory()->create(['role' => 'agent']);
        $agent->syncRoles(['agent']);

        $this->actingAs($agent)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('avgReplyHours', null));
    }
}
