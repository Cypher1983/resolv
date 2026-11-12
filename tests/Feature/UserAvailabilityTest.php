<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
    }

    private function makeUser(string $role): User
    {
        Role::findOrCreate($role, 'web');

        $user = User::factory()->create(['role' => $role]);
        $user->syncRoles([$role]);

        return $user;
    }

    public function test_users_are_available_by_default(): void
    {
        $this->assertTrue($this->makeUser('agent')->fresh()->is_available);
    }

    public function test_admin_can_mark_a_user_away_and_back(): void
    {
        $admin = $this->makeUser('admin');
        $agent = $this->makeUser('agent');

        $this->actingAs($admin)->patch(route('admin.users.update', $agent), ['is_available' => false])->assertSessionHasNoErrors();
        $this->assertFalse($agent->fresh()->is_available);

        $this->actingAs($admin)->patch(route('admin.users.update', $agent), ['is_available' => true])->assertSessionHasNoErrors();
        $this->assertTrue($agent->fresh()->is_available);
    }

    public function test_admin_can_create_a_user_who_is_away(): void
    {
        $this->actingAs($this->makeUser('admin'))->post(route('admin.users.store'), [
            'name' => 'Away Agent',
            'email' => 'away@example.com',
            'role' => 'agent',
            'is_available' => false,
            'password' => 'password-123',
        ])->assertSessionHasNoErrors();

        $this->assertFalse(User::where('email', 'away@example.com')->sole()->is_available);
    }

    public function test_staff_can_toggle_their_own_availability(): void
    {
        $agent = $this->makeUser('agent');

        $this->actingAs($agent)
            ->patch(route('profile.availability'), ['is_available' => false])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertFalse($agent->fresh()->is_available);
    }

    public function test_customers_cannot_set_availability(): void
    {
        $customer = $this->makeUser('customer');

        $this->actingAs($customer)
            ->patch(route('profile.availability'), ['is_available' => false])
            ->assertForbidden();

        $this->assertTrue($customer->fresh()->is_available);
    }

    public function test_availability_must_be_a_boolean(): void
    {
        $this->actingAs($this->makeUser('agent'))
            ->patch(route('profile.availability'), ['is_available' => 'sometimes'])
            ->assertSessionHasErrors('is_available');
    }
}
