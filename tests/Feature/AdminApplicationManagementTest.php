<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminApplicationManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
    }

    public function test_admin_can_create_update_and_delete_an_application(): void
    {
        Role::findOrCreate('admin', 'web');

        $admin = User::factory()->create([
            'role' => 'admin',
        ]);
        $admin->syncRoles(['admin']);

        $team = Team::create([
            'name' => 'Platform',
            'color' => '#2563EB',
            'description' => 'Platform team.',
        ]);

        $createResponse = $this->actingAs($admin)->post(route('admin.applications.store'), [
            'name' => 'Billing Portal',
            'slug' => 'billing-portal',
            'description' => 'Customer billing and invoice portal.',
            'url' => 'https://billing.example.com',
            'color' => '#0EA5E9',
            'team_id' => $team->id,
            'is_active' => true,
        ]);

        $createResponse->assertRedirect();
        $createResponse->assertSessionHasNoErrors();

        $this->assertDatabaseHas('applications', [
            'name' => 'Billing Portal',
            'slug' => 'billing-portal',
            'team_id' => $team->id,
            'is_active' => true,
        ]);

        $applicationId = \App\Models\Application::where('slug', 'billing-portal')->value('id');

        $updateResponse = $this->actingAs($admin)->put(route('admin.applications.update', $applicationId), [
            'name' => 'Billing Suite',
            'slug' => 'billing-suite',
            'description' => 'Updated billing workspace.',
            'url' => 'https://suite.example.com',
            'color' => '#16A34A',
            'team_id' => $team->id,
            'is_active' => false,
        ]);

        $updateResponse->assertRedirect();
        $updateResponse->assertSessionHasNoErrors();

        $this->assertDatabaseHas('applications', [
            'id' => $applicationId,
            'name' => 'Billing Suite',
            'slug' => 'billing-suite',
            'is_active' => false,
        ]);

        $deleteResponse = $this->actingAs($admin)->delete(route('admin.applications.destroy', $applicationId));

        $deleteResponse->assertRedirect();
        $deleteResponse->assertSessionHasNoErrors();

        $this->assertSoftDeleted('applications', [
            'id' => $applicationId,
        ]);
    }

    public function test_non_admin_cannot_create_an_application(): void
    {
        Role::findOrCreate('customer', 'web');

        $user = User::factory()->create([
            'role' => 'customer',
        ]);
        $user->syncRoles(['customer']);

        $response = $this->actingAs($user)->post(route('admin.applications.store'), [
            'name' => 'Unauthorized App',
            'slug' => 'unauthorized-app',
            'color' => '#2563EB',
        ]);

        $response->assertForbidden();
    }
}
