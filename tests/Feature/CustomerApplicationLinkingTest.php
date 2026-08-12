<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Customer;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CustomerApplicationLinkingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
    }

    private function makeAdmin(): User
    {
        Role::findOrCreate('admin', 'web');

        $admin = User::factory()->create(['role' => 'admin']);
        $admin->syncRoles(['admin']);

        return $admin;
    }

    private function makeApplication(string $name): Application
    {
        return Application::create([
            'name' => $name,
            'slug' => str($name)->slug(),
            'is_active' => true,
        ]);
    }

    public function test_admin_can_link_multiple_systems_to_a_customer(): void
    {
        $admin = $this->makeAdmin();
        $customer = Customer::create(['type' => 'company', 'name' => 'Acme Inc', 'is_active' => true]);
        $crm = $this->makeApplication('CRM');
        $billing = $this->makeApplication('Billing Portal');

        $this->actingAs($admin)
            ->put(route('admin.customers.update', $customer->id), [
                'type' => 'company',
                'name' => $customer->name,
                'is_active' => true,
                'application_ids' => [$crm->id, $billing->id],
            ])
            ->assertRedirect();

        $customer->refresh();
        $this->assertEqualsCanonicalizing([$crm->id, $billing->id], $customer->applications->pluck('id')->all());
    }

    public function test_the_same_system_can_be_linked_to_multiple_customers(): void
    {
        $admin = $this->makeAdmin();
        $customerA = Customer::create(['type' => 'company', 'name' => 'Acme Inc', 'is_active' => true]);
        $customerB = Customer::create(['type' => 'company', 'name' => 'Globex Inc', 'is_active' => true]);
        $sharedApp = $this->makeApplication('Shared Platform');

        $this->actingAs($admin)->put(route('admin.customers.update', $customerA->id), [
            'type' => 'company', 'name' => $customerA->name, 'is_active' => true,
            'application_ids' => [$sharedApp->id],
        ])->assertRedirect();

        $this->actingAs($admin)->put(route('admin.customers.update', $customerB->id), [
            'type' => 'company', 'name' => $customerB->name, 'is_active' => true,
            'application_ids' => [$sharedApp->id],
        ])->assertRedirect();

        $this->assertCount(2, $sharedApp->customers()->get());
    }

    public function test_admin_can_unlink_a_system_from_a_customer(): void
    {
        $admin = $this->makeAdmin();
        $customer = Customer::create(['type' => 'company', 'name' => 'Acme Inc', 'is_active' => true]);
        $crm = $this->makeApplication('CRM');
        $billing = $this->makeApplication('Billing Portal');
        $customer->applications()->sync([$crm->id, $billing->id]);

        $this->actingAs($admin)
            ->put(route('admin.customers.update', $customer->id), [
                'type' => 'company',
                'name' => $customer->name,
                'is_active' => true,
                'application_ids' => [$crm->id],
            ])
            ->assertRedirect();

        $customer->refresh();
        $this->assertEqualsCanonicalizing([$crm->id], $customer->applications->pluck('id')->all());
    }
}
