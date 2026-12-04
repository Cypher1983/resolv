<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminCreatedUserVerifiedTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_created_by_an_admin_is_verified_and_can_use_resolv_straight_away(): void
    {
        $this->seed(PermissionSeeder::class);

        Role::findOrCreate('admin', 'web');
        $admin = User::factory()->create(['role' => 'admin']);
        $admin->syncRoles(['admin']);

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Priya Agent',
                'email' => 'priya@resolv.example',
                'role' => 'agent',
                'password' => 'Password123!',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $user = User::where('email', 'priya@resolv.example')->sole();

        $this->assertTrue($user->hasVerifiedEmail());

        $this->actingAs($user)
            ->get(route('tickets.index'))
            ->assertOk();
    }
}
