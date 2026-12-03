<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HelpPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('customer', 'web');
        $this->seed(PermissionSeeder::class);
    }

    public function test_visitors_can_open_the_help_page_without_signing_in(): void
    {
        $this->get(route('help'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Help/Index')
                ->where('auth.user', null));
    }

    public function test_signed_in_users_of_every_role_can_open_the_help_page(): void
    {
        foreach (['customer', 'agent', 'admin'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $user->syncRoles([$role]);

            $this->actingAs($user)
                ->get(route('help'))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Help/Index')
                    ->where('auth.user.role', $role));
        }
    }

    public function test_every_screenshot_the_help_page_uses_exists(): void
    {
        $sections = glob(resource_path('js/Pages/Help/sections/*.js'));
        $this->assertNotEmpty($sections);

        foreach ($sections as $file) {
            preg_match_all("/img: '([^']+)'/", file_get_contents($file), $matches);

            foreach ($matches[1] as $image) {
                $this->assertFileExists(public_path("images/help/{$image}"), basename($file)." uses a missing screenshot: {$image}");
            }
        }
    }
}
