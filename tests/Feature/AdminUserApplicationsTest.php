<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminUserApplicationsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->admin->syncRoles(['admin']);
    }

    private function makeApplication(string $name, bool $active = true): Application
    {
        return Application::create([
            'name' => $name,
            'slug' => str($name)->slug(),
            'color' => '#2563EB',
            'is_active' => $active,
        ]);
    }

    public function test_admin_can_create_an_agent_with_supported_applications(): void
    {
        $billing = $this->makeApplication('Billing Portal');
        $crm = $this->makeApplication('CRM');

        $this->actingAs($this->admin)
            ->post(route('admin.users.store'), [
                'name' => 'Jane Agent',
                'email' => 'jane@example.com',
                'role' => 'agent',
                'application_ids' => [$billing->id, $crm->id],
                'password' => 'password-123',
            ])
            ->assertSessionHasNoErrors();

        $agent = User::where('email', 'jane@example.com')->sole();

        $this->assertEqualsCanonicalizing([$billing->id, $crm->id], $agent->supportedApplications()->pluck('applications.id')->all());
        $this->assertTrue($billing->supportAgents->contains($agent));
    }

    public function test_admin_can_replace_an_agents_supported_applications(): void
    {
        $billing = $this->makeApplication('Billing Portal');
        $crm = $this->makeApplication('CRM');
        $agent = User::factory()->create(['role' => 'agent']);
        $agent->supportedApplications()->attach($billing);

        $this->actingAs($this->admin)
            ->patch(route('admin.users.update', $agent), ['application_ids' => [$crm->id]])
            ->assertSessionHasNoErrors();

        $this->assertSame([$crm->id], $agent->supportedApplications()->pluck('applications.id')->all());
    }

    public function test_updating_other_fields_leaves_supported_applications_untouched(): void
    {
        $billing = $this->makeApplication('Billing Portal');
        $agent = User::factory()->create(['role' => 'agent']);
        $agent->supportedApplications()->attach($billing);

        $this->actingAs($this->admin)
            ->patch(route('admin.users.update', $agent), ['name' => 'Renamed'])
            ->assertSessionHasNoErrors();

        $this->assertSame([$billing->id], $agent->supportedApplications()->pluck('applications.id')->all());
    }

    public function test_unknown_application_ids_are_rejected(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);

        $this->actingAs($this->admin)
            ->patch(route('admin.users.update', $agent), ['application_ids' => [999]])
            ->assertSessionHasErrors('application_ids.0');
    }

    public function test_users_index_lists_active_applications_and_each_users_supported_applications(): void
    {
        $billing = $this->makeApplication('Billing Portal');
        $this->makeApplication('Legacy System', active: false);
        $this->admin->supportedApplications()->attach($billing);

        $this->actingAs($this->admin)
            ->get(route('admin.users.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('applications', 1)
                ->where('applications.0.name', 'Billing Portal')
                ->has('users.data.0.supported_applications', 1));
    }
}
