<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminTeamManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
    }

    public function test_admin_can_create_a_team(): void
    {
        Role::findOrCreate('admin', 'web');

        $admin = User::factory()->create([
            'role' => 'admin',
        ]);
        $admin->syncRoles(['admin']);

        $response = $this->actingAs($admin)->post(route('admin.teams.store'), [
            'name' => 'Support Team',
            'description' => 'Handles inbound support tickets.',
            'color' => '#2563EB',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('teams', [
            'name' => 'Support Team',
            'description' => 'Handles inbound support tickets.',
            'color' => '#2563EB',
        ]);
    }

    public function test_non_admin_cannot_create_a_team(): void
    {
        Role::findOrCreate('customer', 'web');

        $user = User::factory()->create([
            'role' => 'customer',
        ]);
        $user->syncRoles(['customer']);

        $response = $this->actingAs($user)->post(route('admin.teams.store'), [
            'name' => 'Unauthorized Team',
            'color' => '#2563EB',
        ]);

        $response->assertForbidden();
    }
}
