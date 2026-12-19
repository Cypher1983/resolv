<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserThemeTest extends TestCase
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

    public function test_staff_default_to_the_dark_theme(): void
    {
        $this->assertSame('dark', $this->makeUser('agent')->fresh()->theme);
    }

    public function test_staff_can_choose_a_theme(): void
    {
        $agent = $this->makeUser('agent');

        $this->actingAs($agent)->patch(route('profile.theme'), ['theme' => 'light'])->assertSessionHasNoErrors();
        $this->assertSame('light', $agent->fresh()->theme);

        $this->actingAs($agent)->patch(route('profile.theme'), ['theme' => 'dark'])->assertSessionHasNoErrors();
        $this->assertSame('dark', $agent->fresh()->theme);
    }

    public function test_an_unknown_theme_is_rejected(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->patch(route('profile.theme'), ['theme' => 'neon'])->assertSessionHasErrors('theme');
        $this->assertSame('dark', $admin->fresh()->theme);
    }

    public function test_customers_cannot_choose_a_theme(): void
    {
        $customer = $this->makeUser('customer');

        $this->actingAs($customer)->patch(route('profile.theme'), ['theme' => 'dark'])->assertForbidden();
    }
}
