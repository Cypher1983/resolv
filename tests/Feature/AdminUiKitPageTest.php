<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminUiKitPageTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role): User
    {
        Role::findOrCreate($role, 'web');

        $user = User::factory()->create(['role' => $role]);
        $user->syncRoles([$role]);

        return $user;
    }

    public function test_admin_can_view_the_ui_kit_page(): void
    {
        $this->seed(PermissionSeeder::class);

        $this->actingAs($this->makeUser('admin'))
            ->get(route('admin.ui-kit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/UiKit/Index'));
    }

    public function test_agents_and_guests_cannot_view_the_ui_kit_page(): void
    {
        $this->seed(PermissionSeeder::class);

        $this->actingAs($this->makeUser('agent'))->get(route('admin.ui-kit'))->assertForbidden();

        auth()->logout();
        $this->get(route('admin.ui-kit'))->assertRedirect(route('login'));
    }
}
