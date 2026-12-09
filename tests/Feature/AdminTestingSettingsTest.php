<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\TestingMode;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminTestingSettingsTest extends TestCase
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

    public function test_admin_can_view_the_testing_page(): void
    {
        TestingMode::save(true, ['tester@example.com']);

        $this->actingAs($this->makeUser('admin'))
            ->get(route('admin.testing.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Testing/Index')
                ->where('enabled', true)
                ->where('recipients', ['tester@example.com']));
    }

    public function test_non_admins_cannot_view_or_change_testing_settings(): void
    {
        foreach (['agent', 'customer'] as $role) {
            $user = $this->makeUser($role);

            $this->actingAs($user)->get(route('admin.testing.index'))->assertForbidden();
            $this->actingAs($user)
                ->put(route('admin.testing.update'), ['enabled' => true, 'recipients' => ['x@example.com']])
                ->assertForbidden();
        }

        $this->assertFalse(TestingMode::enabled());
    }

    public function test_every_permission_does_not_unlock_the_page_without_the_admin_role(): void
    {
        $agent = $this->makeUser('agent');
        $agent->givePermissionTo(Permission::all());

        $this->actingAs($agent)->get(route('admin.testing.index'))->assertForbidden();
    }

    public function test_admin_can_turn_testing_mode_on_and_off(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)
            ->put(route('admin.testing.update'), ['enabled' => true, 'recipients' => ['Tester@Example.com', 'qa@example.com']])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertTrue(TestingMode::enabled());
        $this->assertSame(['tester@example.com', 'qa@example.com'], TestingMode::recipients());

        $this->actingAs($admin)
            ->put(route('admin.testing.update'), ['enabled' => false, 'recipients' => ['qa@example.com']])
            ->assertSessionHasNoErrors();

        $this->assertFalse(TestingMode::enabled());
        $this->assertSame(
            ['Testing mode turned on', 'Testing mode turned off'],
            Activity::where('log_name', 'testing-mode')->orderBy('id')->pluck('description')->all(),
        );
    }

    public function test_testing_mode_cannot_be_turned_on_without_recipients(): void
    {
        $this->actingAs($this->makeUser('admin'))
            ->put(route('admin.testing.update'), ['enabled' => true, 'recipients' => []])
            ->assertSessionHasErrors('recipients');

        $this->assertFalse(TestingMode::enabled());
    }

    public function test_recipients_must_be_valid_emails(): void
    {
        $this->actingAs($this->makeUser('admin'))
            ->put(route('admin.testing.update'), ['enabled' => true, 'recipients' => ['not-an-email']])
            ->assertSessionHasErrors('recipients.0');

        $this->assertFalse(TestingMode::enabled());
    }

    public function test_staff_see_the_banner_and_only_admins_see_the_addresses(): void
    {
        TestingMode::save(true, ['tester@example.com']);

        $this->actingAs($this->makeUser('admin'))->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('testingMode.recipients', ['tester@example.com']));

        $this->actingAs($this->makeUser('agent'))->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('testingMode.recipients', null));

        $this->actingAs($this->makeUser('customer'))->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('testingMode', null));
    }

    public function test_no_banner_when_testing_mode_is_off(): void
    {
        $this->actingAs($this->makeUser('admin'))->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('testingMode', null));
    }
}
