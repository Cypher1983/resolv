<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ThemeSharingTest extends TestCase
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

    public function test_the_shared_theme_follows_the_role(): void
    {
        $agent = $this->makeUser('agent');
        $agent->update(['theme' => 'light']);

        $this->actingAs($agent)->get(route('profile.edit'))
            ->assertInertia(fn (Assert $page) => $page->where('theme', 'light'));

        $agent->update(['theme' => 'dark']);

        $this->actingAs($agent)->get(route('profile.edit'))
            ->assertInertia(fn (Assert $page) => $page->where('theme', 'dark'));
    }

    public function test_customers_always_get_the_light_theme_even_if_a_dark_value_is_stored(): void
    {
        $customer = $this->makeUser('customer');
        $customer->forceFill(['theme' => 'dark'])->save();

        $this->actingAs($customer)->get(route('profile.edit'))
            ->assertInertia(fn (Assert $page) => $page->where('theme', 'light'));
    }

    public function test_guests_get_the_light_theme(): void
    {
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('theme', 'light'));
    }

    public function test_the_dark_class_is_rendered_on_the_html_element_for_dark_staff(): void
    {
        $agent = $this->makeUser('agent');

        $this->actingAs($agent)->get(route('profile.edit'))->assertSee('<html lang="en" class="dark">', false);

        $agent->update(['theme' => 'light']);

        $this->actingAs($agent)->get(route('profile.edit'))->assertDontSee('class="dark"', false);
    }
}
