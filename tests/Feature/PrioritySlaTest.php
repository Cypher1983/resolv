<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PrioritySlaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
    }

    public function test_admin_can_view_priority_sla_settings(): void
    {
        Role::findOrCreate('admin', 'web');

        $admin = User::factory()->create(['role' => 'admin']);
        $admin->syncRoles(['admin']);

        $this->actingAs($admin)
            ->get(route('admin.priorities.index'))
            ->assertOk()
            ->assertInertia(
                fn(Assert $page) => $page
                    ->component('Admin/Priorities/Index')
                    ->has('priorities', 4)
            );
    }

    public function test_admin_can_update_priority_resolution_time(): void
    {
        Role::findOrCreate('admin', 'web');

        $admin = User::factory()->create(['role' => 'admin']);
        $admin->syncRoles(['admin']);

        $this->actingAs($admin)
            ->patch('/admin/priorities/high', [
                'name' => 'High',
                'color' => '#F59E0B',
                'description' => 'High impact incidents',
                'time_to_resolve' => 8,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('priorities', [
            'slug' => 'high',
            'time_to_resolve' => 8,
        ]);
    }

    public function test_ticket_create_page_exposes_priority_slas(): void
    {
        Role::findOrCreate('customer', 'web');

        $customer = User::factory()->create(['role' => 'customer']);
        $customer->syncRoles(['customer']);

        $this->actingAs($customer)
            ->get(route('tickets.create'))
            ->assertOk()
            ->assertInertia(
                fn(Assert $page) => $page
                    ->component('Tickets/Create')
                    ->has('priorities', 4)
                    ->where('priorities.0.time_to_resolve', fn($value) => is_int($value) && $value > 0)
            );
    }
}
