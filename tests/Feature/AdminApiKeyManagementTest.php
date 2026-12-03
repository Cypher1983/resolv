<?php

namespace Tests\Feature;

use App\Models\ApiKey;
use App\Models\Application;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminApiKeyManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $admin->syncRoles(['admin']);

        return $admin;
    }

    private function application(): Application
    {
        return Application::create([
            'name' => 'Company Website',
            'slug' => 'company-website',
            'color' => '#2563EB',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_view_the_api_keys_page(): void
    {
        $application = $this->application();
        ApiKey::issue($application, 'Contact form');

        $this->actingAs($this->admin())
            ->get(route('admin.api-keys.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ApiKeys/Index')
                ->has('apiKeys', 1)
                ->missing('apiKeys.0.key_hash')
                ->where('issuedKey', null));
    }

    public function test_admin_can_create_a_key_and_sees_the_plain_key_once(): void
    {
        $admin = $this->admin();
        $application = $this->application();

        $response = $this->actingAs($admin)->post(route('admin.api-keys.store'), [
            'name' => 'Contact form',
            'application_id' => $application->id,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $apiKey = ApiKey::sole();
        $issued = session('issued_api_key');

        $this->assertSame('Contact form', $apiKey->name);
        $this->assertSame($application->id, $apiKey->application_id);
        $this->assertSame($admin->id, $apiKey->created_by);
        $this->assertStringStartsWith(ApiKey::PREFIX, $issued['key']);
        $this->assertSame(ApiKey::hash($issued['key']), $apiKey->key_hash);
        $this->assertSame(substr($issued['key'], 0, 12), $apiKey->key_prefix);
        $this->assertDatabaseMissing('api_keys', ['key_hash' => $issued['key']]);
    }

    public function test_creating_a_key_requires_a_name_and_an_existing_application(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.api-keys.store'), ['name' => '', 'application_id' => 999])
            ->assertSessionHasErrors(['name', 'application_id']);

        $this->assertDatabaseCount('api_keys', 0);
    }

    public function test_admin_can_rename_a_key(): void
    {
        [$apiKey] = ApiKey::issue($this->application(), 'Old name');

        $this->actingAs($this->admin())
            ->put(route('admin.api-keys.update', $apiKey), ['name' => 'New name'])
            ->assertSessionHasNoErrors();

        $this->assertSame('New name', $apiKey->fresh()->name);
    }

    public function test_admin_can_revoke_a_key(): void
    {
        [$apiKey, $plain] = ApiKey::issue($this->application(), 'Contact form');

        $this->actingAs($this->admin())
            ->post(route('admin.api-keys.revoke', $apiKey))
            ->assertSessionHasNoErrors();

        $this->assertNotNull($apiKey->fresh()->revoked_at);
        $this->assertNull(ApiKey::findActive($plain));
    }

    public function test_admin_can_delete_a_key(): void
    {
        [$apiKey] = ApiKey::issue($this->application(), 'Contact form');

        $this->actingAs($this->admin())
            ->delete(route('admin.api-keys.destroy', $apiKey))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('api_keys', ['id' => $apiKey->id]);
    }

    public function test_admin_can_create_an_integration_key_with_scopes(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post(route('admin.api-keys.store'), [
            'type' => 'integration',
            'name' => 'WatchTowerX',
            'scopes' => ['tickets:read', 'summary:read'],
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $apiKey = ApiKey::sole();
        $issued = session('issued_api_key');

        $this->assertNull($apiKey->application_id);
        $this->assertTrue($apiKey->isIntegration());
        $this->assertSame(['tickets:read', 'summary:read'], $apiKey->scopes);
        $this->assertSame($admin->id, $apiKey->created_by);
        $this->assertSame(ApiKey::hash($issued['key']), $apiKey->key_hash);
    }

    public function test_an_integration_key_needs_at_least_one_scope(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.api-keys.store'), ['type' => 'integration', 'name' => 'WatchTowerX', 'scopes' => []])
            ->assertSessionHasErrors('scopes');

        $this->assertDatabaseCount('api_keys', 0);
    }

    public function test_an_integration_key_rejects_unknown_scopes(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.api-keys.store'), [
                'type' => 'integration',
                'name' => 'WatchTowerX',
                'scopes' => ['tickets:read', 'tickets:delete'],
            ])
            ->assertSessionHasErrors('scopes.1');

        $this->assertDatabaseCount('api_keys', 0);
    }

    public function test_an_integration_key_ignores_an_application(): void
    {
        $application = $this->application();

        $this->actingAs($this->admin())
            ->post(route('admin.api-keys.store'), [
                'type' => 'integration',
                'name' => 'WatchTowerX',
                'application_id' => $application->id,
                'scopes' => ['tickets:read'],
            ])
            ->assertSessionHasNoErrors();

        $this->assertNull(ApiKey::sole()->application_id);
    }

    public function test_the_api_keys_page_lists_scopes_and_integration_keys(): void
    {
        ApiKey::issueIntegration('WatchTowerX', ['tickets:read', 'tickets:write']);

        $this->actingAs($this->admin())
            ->get(route('admin.api-keys.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('scopes', ApiKey::SCOPES)
                ->where('apiKeys.0.application_id', null)
                ->where('apiKeys.0.scopes', ['tickets:read', 'tickets:write']));
    }

    public function test_admin_can_revoke_an_integration_key(): void
    {
        [$apiKey, $plain] = ApiKey::issueIntegration('WatchTowerX', ['tickets:read']);

        $this->actingAs($this->admin())
            ->post(route('admin.api-keys.revoke', $apiKey))
            ->assertSessionHasNoErrors();

        $this->assertNull(ApiKey::findActive($plain));
    }

    public function test_agents_cannot_create_integration_keys(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $agent->syncRoles(['agent']);

        $this->actingAs($agent)
            ->post(route('admin.api-keys.store'), ['type' => 'integration', 'name' => 'X', 'scopes' => ['tickets:read']])
            ->assertForbidden();

        $this->assertDatabaseCount('api_keys', 0);
    }

    public function test_agents_cannot_manage_api_keys(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $agent->syncRoles(['agent']);

        [$apiKey] = ApiKey::issue($this->application(), 'Contact form');

        $this->actingAs($agent)->get(route('admin.api-keys.index'))->assertForbidden();
        $this->actingAs($agent)->post(route('admin.api-keys.store'), ['name' => 'X', 'application_id' => $apiKey->application_id])->assertForbidden();
        $this->actingAs($agent)->put(route('admin.api-keys.update', $apiKey), ['name' => 'X'])->assertForbidden();
        $this->actingAs($agent)->post(route('admin.api-keys.revoke', $apiKey))->assertForbidden();
        $this->actingAs($agent)->delete(route('admin.api-keys.destroy', $apiKey))->assertForbidden();
    }
}
